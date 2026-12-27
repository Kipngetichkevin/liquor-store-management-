"""Copy php.exe, two PHP extensions and exactly the DLLs they need: collect_runtime.py <conda env> <output>"""
import glob
import os
import shutil
import sys

import pefile

env, out = sys.argv[1:3]
library = os.path.join(env, 'Library')

available = {}
for folder in (os.path.join(library, 'bin'), env):
    for path in glob.glob(os.path.join(folder, '*.dll')):
        available.setdefault(os.path.basename(path).lower(), path)

os.makedirs(os.path.join(out, 'ext'))
extensions = [os.path.join(library, 'ext', name) for name in ('php_openssl.dll', 'php_zip.dll')]
queue = [os.path.join(library, 'bin', 'php.exe')] + extensions
seen = set()

while queue:
    path = queue.pop()
    if path in seen:
        continue
    seen.add(path)
    shutil.copy(path, os.path.join(out, 'ext') if path in extensions else out)
    pe = pefile.PE(path, fast_load=True)
    pe.parse_data_directories([1, 13])  # imports and delayed imports
    for table in ('DIRECTORY_ENTRY_IMPORT', 'DIRECTORY_ENTRY_DELAY_IMPORT'):
        for entry in getattr(pe, table, []):
            name = entry.dll.decode().lower()
            # api-ms-win-* and ucrtbase are part of Windows 10 and later
            if name in available and not name.startswith('api-ms-win-') and name != 'ucrtbase.dll':
                queue.append(available[name])
