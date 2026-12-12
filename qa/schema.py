"""Static cross-check for GoBurn's seven migrations. Does not execute SQL."""
from pathlib import Path
import re
import sys

MIGRATIONS = '001_initial 002_access 003_analysis_page 004_intelligence 005_creatives 006_observation_sources 007_member_credentials'.split()

def check(root):
    php = (root / 'deploy/schema-check.php').read_text()
    columns = dict(re.findall(r"'(\w+)'\s*=>\s*'([\w,]+)'", php.split('$required=[')[1].split('];')[0]))
    keys = {name: re.findall(r"'(\w+)'", items) for name, items in
            re.findall(r"'(\w+)'\s*=>\s*\[([^\]]+)\]", php.split('$primary=[')[1].split('];')[0])}
    if len(columns) != 8 or columns.keys() != keys.keys():
        raise ValueError('Unexpected PHP schema contract')
    tables, primary = {}, {}
    for name in MIGRATIONS:
        sql = (root / 'database' / (name + '.sql')).read_text()
        sql = re.sub(r"^\s*--.*$|'(?:[^']|'')*'", '', sql, flags=re.M)
        for statement in filter(str.strip, sql.split(';')):
            create = re.fullmatch(r'CREATE TABLE (?:IF NOT EXISTS )?(\w+)\s*\((.*)\)\s*ENGINE=.*', statement.strip(), re.S)
            alter = re.fullmatch(r'ALTER TABLE (\w+)\s+(.*)', statement.strip(), re.S)
            if not (create or alter):
                raise ValueError('Unsupported migration in ' + name)
            table, body = (create or alter).groups()
            if create:
                if table in tables:
                    raise ValueError('Duplicate table ' + table)
                tables[table] = set()
            for line in re.split(r',\s*(?![^()]*\))', body.strip()):
                line = line.strip()
                if line.startswith(('INDEX ', 'ADD INDEX ', 'CONSTRAINT ')):
                    continue
                pk = re.fullmatch(r'PRIMARY KEY\s*\((.*)\)', line)
                if pk:
                    primary[table] = [x.strip() for x in pk[1].split(',')]
                    continue
                if alter and not line.startswith('ADD COLUMN '):
                    raise ValueError('Unsupported ALTER in ' + name)
                column = line.removeprefix('ADD COLUMN ').split()[0]
                if column in tables[table]:
                    raise ValueError('Duplicate column ' + table + '.' + column)
                tables[table].add(column)
                if 'PRIMARY KEY' in line:
                    primary[table] = [column]
    if tables.keys() != columns.keys():
        raise ValueError('Unexpected table set')
    for table, expected in columns.items():
        missing = set(expected.split(',')) - tables[table]
        if missing:
            raise ValueError(f'{table} missing {sorted(missing)}')
        if primary.get(table) != keys[table]:
            raise ValueError('Primary key mismatch on ' + table)
    print('Static only: 7 migrations, 8 tables,', sum(len(v.split(',')) for v in columns.values()), 'required columns, 8 primary keys')

if __name__ == '__main__':
    check(Path(sys.argv[1]))
