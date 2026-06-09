$currentDir = Get-Location
$env:PATH = "$currentDir;$env:PATH"
echo "y" | npx impeccable skills install
