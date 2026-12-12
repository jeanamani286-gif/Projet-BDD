# Sauvegarde quotidienne de la base gestion_commandes avec mysqldump.
# Les identifiants sont lus dans un fichier d'options hors du projet
# (mysql-backup.cnf, avec les lignes [client], user=backup_shop et password=...),
# pour que le script tourne tout seul sans demander de mot de passe.

param(
    [string]$MysqlDump = "C:\wamp64\bin\mysql\mysql9.1.0\bin\mysqldump.exe",
    [string]$OptionsFile = "C:\Users\ajp81\mysql-backup.cnf",
    [string]$Dossier = "C:\Users\ajp81\Sauvegardes_gestion_commandes",
    [int]$JoursConserves = 7
)

$ErrorActionPreference = "Stop"

if (-not (Test-Path $Dossier)) {
    New-Item -ItemType Directory -Path $Dossier | Out-Null
}

$date = Get-Date -Format "yyyy-MM-dd_HHmm"
$fichier = Join-Path $Dossier "gestion_commandes_$date.sql"

# --result-file écrit le fichier directement, ce qui évite les problèmes
# d'encodage d'une redirection PowerShell
& $MysqlDump --defaults-extra-file="$OptionsFile" `
    --databases gestion_commandes `
    --routines --triggers --events `
    --single-transaction `
    --no-tablespaces `
    --result-file="$fichier"

if ($LASTEXITCODE -ne 0) {
    throw "La sauvegarde a échoué (code $LASTEXITCODE)"
}

Write-Output "Sauvegarde créée : $fichier"

# On supprime les sauvegardes plus vieilles que le nombre de jours demandé
Get-ChildItem -Path $Dossier -Filter "gestion_commandes_*.sql" |
    Where-Object { $_.LastWriteTime -lt (Get-Date).AddDays(-$JoursConserves) } |
    Remove-Item
