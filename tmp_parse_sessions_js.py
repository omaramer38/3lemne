import re
from pathlib import Path
import tempfile
import subprocess
path = Path('resources/views/sessions/index.blade.php')
text = path.read_text(encoding='utf-8')
match = re.search(r'<script>(.*)</script>', text, re.S)
if not match:
    raise SystemExit('script not found')
js = match.group(1)
js = re.sub(r'const\s+sessionStore\s*=\s*@json\([^;]*\);', 'const sessionStore = null;', js)
js = re.sub(r'const\s+subjectGroups\s*=\s*@json\([^;]*\);', 'const subjectGroups = null;', js)
js = re.sub(r'@foreach\([^)]*\).*?@endforeach', '/* loop */', js, flags=re.S)
js = re.sub(r'@if\([^)]*\).*?@endif', '/* if */', js, flags=re.S)
js = re.sub(r'@csrf|@method\([^)]*\)', '', js)
js = re.sub(r'\{\{[^}]*\}\}', '""', js)
js = re.sub(r'\{\{\s*([^}]*)\s*\}\}', '""', js)
with tempfile.NamedTemporaryFile(mode='w', suffix='.js', delete=False, encoding='utf-8') as tmp:
    tmp.write(js)
    print('temp file', tmp.name)
result = subprocess.run(['node', '-e', f'new Function(require("fs").readFileSync({tmp.name!r}, "utf-8"))'], capture_output=True, text=True)
if result.returncode != 0:
    print('node parse failed')
    print('stdout:')
    print(result.stdout)
    print('stderr:')
    print(result.stderr)
    raise SystemExit(result.returncode)
print('node parse ok')
