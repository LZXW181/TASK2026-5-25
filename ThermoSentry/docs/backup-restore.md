# Backup and Restore Documentation

## How to Trigger Backups

To trigger a manual backup of the ThermoSentry application:

1. Navigate to the application dashboard.
2. Go to **System** → **Backups**.
3. Click **Create Backup**.
4. Provide a descriptive name for the backup (optional).
5. Confirm the backup creation.

Backups can also be triggered via the API endpoint:
```
POST /api/backups
```

## How to List Available Backups

To list all available backups:

1. Go to **System** → **Backups**.
2. The list displays backup name, creation date, size, and status.

Via the API:
```
GET /api/backups
```

## How to Restore from Backup

To restore from a backup:

1. Navigate to **System** → **Backups**.
2. Select the backup you want to restore.
3. Click **Restore**.
4. Confirm the restoration process.

Note: Restoration will overwrite current data. A backup of the current state is automatically created before restoration.

Via the API:
```
POST /api/backups/{backup_id}/restore
```

## Backup Retention Policy

- Daily backups are retained for 30 days.
- Weekly backups are retained for 12 months.
- Monthly backups are retained for 5 years.
- Manual backups are retained indefinitely unless explicitly deleted.

You can configure retention policies in **Settings** → **Backup Configuration**.

## Troubleshooting

**Backup creation fails:**
- Check disk space in the backup storage location.
- Ensure proper permissions for the backup directory.
- Verify network connectivity if using remote storage.

**Restoration fails:**
- Ensure the backup file is not corrupted (check backup integrity).
- Verify sufficient disk space for restoration.
- Check application logs for specific error messages.

**Backup not listed:**
- Refresh the backup list.
- Check if backups are stored in a different location.
- Verify backup retention settings.