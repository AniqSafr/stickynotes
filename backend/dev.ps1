<#
.SYNOPSIS
    Starts StickyNotes locally on Windows, without Docker.

.DESCRIPTION
    Runs the Laravel dev server and the Vite dev server side by side.
    Production still uses Docker (docker-compose.yml) — this script is local-dev only.

        Laravel  ->  http://localhost:8001
        Vite     ->  http://localhost:5173

    Port 8001, not the Laravel default 8000 — another project's container
    (sf-backend) already binds 8000 on this machine.

    Press Ctrl+C to stop both.

    No APP_ENV juggling needed: backend/.env IS the local config, so this
    script and every bare `php artisan` command use it by default. Production
    config sits in .env.production and is only read with --env=production.
#>

$ErrorActionPreference = 'Stop'

Push-Location $PSScriptRoot

try {
    # Vite writes public/hot with its dev server URL and removes it on a clean
    # exit — but not if the process was killed. A stale hot file points @vite()
    # at a dead server, so no CSS or JS loads at all.
    if (Test-Path public/hot) {
        Remove-Item public/hot -Force
    }

    if (-not (Test-Path vendor)) {
        Write-Host 'vendor/ missing — running composer install...' -ForegroundColor Yellow
        composer install
    }

    if (-not (Test-Path node_modules)) {
        Write-Host 'node_modules/ missing — running npm install...' -ForegroundColor Yellow
        npm install
    }

    if (-not (Test-Path database/database.sqlite)) {
        Write-Host 'Creating database/database.sqlite...' -ForegroundColor Yellow
        New-Item -ItemType File database/database.sqlite | Out-Null
        php artisan migrate
    }

    npx concurrently -c "#93c5fd,#fdba74" -n server,vite --kill-others `
        "php artisan serve --port=8001" `
        "npm run dev"
}
finally {
    Pop-Location
}
