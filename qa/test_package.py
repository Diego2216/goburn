"""Run with python3 qa/test_package.py dist/goburn-ftp.zip."""
from io import BytesIO
import sys
import unittest
import warnings
from zipfile import ZipFile, ZipInfo
from package_check import verify, MANIFEST

class PackageTests(unittest.TestCase):
    def reject(self, replace=None, omit=None, extra=None):
        buffer = BytesIO()
        with ZipFile(self.source) as src, ZipFile(buffer, 'w') as out:
            for name in src.namelist():
                if name != omit:
                    out.writestr(name, (replace or {}).get(name, src.read(name)))
            if extra:
                with warnings.catch_warnings():
                    warnings.simplefilter('ignore', UserWarning)
                    out.writestr(*extra)
        with self.assertRaises(ValueError):
            verify(buffer)

    def test_reference(self):
        self.assertEqual(verify(self.source), 61)

    def test_private_config(self):
        self.reject(extra=('goburn-private/config/meta.php', b'fixture'))

    def test_changed_page(self):
        self.reject(replace={'site/meta-integracao.php': b'changed'})

    def test_duplicate(self):
        self.reject(extra=('site/index.php', b'duplicate'))

    def test_omitted(self):
        self.reject(omit='goburn-private/app/meta_setup.php')

    def test_manifest(self):
        self.reject(replace={MANIFEST:b'changed'})

    def test_link_with_matching_content(self):
        link = ZipInfo('site/index.php')
        link.external_attr = 0o120777 << 16
        with ZipFile(self.source) as src:
            self.reject(omit=link.filename, extra=(link,src.read(link.filename)))

if __name__ == '__main__':
    PackageTests.source = sys.argv.pop(1)
    unittest.main()
