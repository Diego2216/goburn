"""Verify the pinned GoBurn FTP artifact offline, without extracting it."""
from hashlib import sha256
from pathlib import Path
from stat import S_IFMT, S_IFREG
from zipfile import ZipFile, BadZipFile
import re
import sys

REFERENCE = Path(__file__).with_name('package.sha256')
MANIFEST = 'SHA256SUMS.txt'

def verify(path):
    reference = REFERENCE.read_bytes()
    expected = {}
    for line in reference.decode('ascii').splitlines():
        match = re.fullmatch(r'([0-9a-f]{64})  ([A-Za-z0-9_./-]+)', line)
        if not match:
            raise ValueError('Invalid reference')
        digest, name = match.groups()
        if name in expected or set(name.split('/')) & {'', '.', '..'}:
            raise ValueError('Invalid reference path')
        expected[name] = digest
    if not expected or MANIFEST in expected:
        raise ValueError('Invalid reference set')
    with ZipFile(path) as archive:
        entries = archive.infolist()
        if len(entries) != len(expected)+1 or set(archive.namelist()) != set(expected) | {MANIFEST}:
            raise ValueError('Unexpected, duplicate or missing entry')
        for info in entries:
            if (info.orig_filename != info.filename or info.flag_bits & 1 or
                    S_IFMT(info.external_attr >> 16) not in (0, S_IFREG) or
                    info.file_size > 8 * 1024 * 1024):
                raise ValueError('Unsupported archive entry')
            data = archive.read(info)
            if info.filename == MANIFEST:
                if data != reference:
                    raise ValueError('Manifest mismatch')
            elif sha256(data).hexdigest() != expected[info.filename]:
                raise ValueError('Content mismatch')
    return len(expected)

if __name__ == '__main__':
    try:
        count = verify(sys.argv[1])
    except (ValueError, OSError, BadZipFile, IndexError, NotImplementedError) as error:
        sys.exit('Package rejected: ' + str(error))
    print(f'Package matches pinned reference: {count} files plus manifest')
