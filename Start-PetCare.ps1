$ErrorActionPreference = 'Stop'
Set-Location -LiteralPath $PSScriptRoot
docker compose up -d --build
if ($LASTEXITCODE -ne 0) { throw 'PetCare gagal dijalankan. Periksa docker compose logs.' }
Write-Host 'PetCare: http://localhost:5180' -ForegroundColor Green
Write-Host 'Email lokal: http://localhost:8125'
Write-Host 'Akun demo: customer@petcare.test / PetCare2026!'
