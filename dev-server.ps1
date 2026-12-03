# start een lokale server zonder docker: http://localhost:8000
# gebruik: rechtermuisknop > "Uitvoeren met PowerShell", of in de terminal: ./dev-server.ps1
$php = (Get-Command php).Source
$ext = Join-Path (Split-Path $php) 'ext'
php -d "extension_dir=$ext" -d extension=pdo_sqlite -d extension=mbstring -d extension=fileinfo `
    -d upload_max_filesize=16M -d post_max_size=20M -S localhost:8000 -t $PSScriptRoot (Join-Path $PSScriptRoot "dev-router.php")
