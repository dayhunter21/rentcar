# Lightweight PowerShell helper to run tests inside the PHP 8.3 container
$composeFile = "docker-compose.test.yml"
Write-Host "Starting test environment (build if needed)..."
docker compose -f $composeFile up --build --abort-on-container-exit --exit-code-from app
