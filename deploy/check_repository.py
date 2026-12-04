"""Reject runtime data and obvious embedded credentials before publication."""
import pathlib
import re
import subprocess

files = subprocess.check_output(['git', 'ls-files', '-z']).decode().split('\0')
for name in filter(None, files):
    p = pathlib.Path(name)
    allowed = name in {'.gitignore', '.gitattributes', 'README.md'} or name.startswith((
        '.github/workflows/', 'deploy/', 'wp-content/plugins/hormone-harmonie/',
        'wp-content/themes/hormone-harmonie/'))
    assert allowed, f'Unexpected tracked path: {name}'
    assert p.suffix.lower() not in {'.sql', '.log', '.pem', '.key', '.bak'}, name
    assert p.name != 'wp-config.php' and not p.name.startswith('.env'), name
    if p.suffix.lower() in {'.php', '.json', '.js', '.yml', '.md', '.sh'}:
        text = p.read_text(encoding='utf-8-sig')
        assert not re.search(r'(?:sk_(?:live|test)_|whsec_)[A-Za-z0-9]{16,}', text), f'Embedded secret: {name}'
        assert not re.search(r'-----BEGIN (?:OPENSSH |RSA |EC )?PRIVATE KEY-----', text), name
print('Repository allowlist and credential scan passed.')
