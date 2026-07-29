import { useState, useEffect } from 'react';
import { getBackups, createBackup, restoreBackup } from '../../api/admin';

const BackupPanel = () => {
  const [backups, setBackups] = useState([]);
  const [loading, setLoading] = useState(true);
  const [creating, setCreating] = useState(false);
  const [restoring, setRestoring] = useState(null);
  const [error, setError] = useState(null);
  const [success, setSuccess] = useState(null);

  useEffect(() => {
    loadBackups();
  }, []);

  const loadBackups = async () => {
    try {
      setLoading(true);
      setError(null);
      const data = await getBackups();
      setBackups(data);
    } catch (err) {
      console.error('Failed to load backups:', err);
      setError('Failed to load backups');
    } finally {
      setLoading(false);
    }
  };

  const handleCreateBackup = async () => {
    try {
      setCreating(true);
      setError(null);
      setSuccess(null);
      await createBackup();
      setSuccess('Backup created successfully');
      await loadBackups();
    } catch (err) {
      console.error('Failed to create backup:', err);
      setError('Failed to create backup');
    } finally {
      setCreating(false);
    }
  };

  const handleRestore = async (backup) => {
    const confirmed = window.confirm(
      `Are you sure you want to restore backup from ${new Date(backup.created_at).toLocaleString()}?\n\nThis will overwrite current data.`
    );
    if (!confirmed) return;

    try {
      setRestoring(backup.id);
      setError(null);
      setSuccess(null);
      await restoreBackup(backup.id);
      setSuccess('Backup restored successfully');
    } catch (err) {
      console.error('Failed to restore backup:', err);
      setError('Failed to restore backup');
    } finally {
      setRestoring(null);
    }
  };

  const formatFileSize = (bytes) => {
    if (!bytes) return 'N/A';
    const units = ['B', 'KB', 'MB', 'GB'];
    let size = bytes;
    let unitIndex = 0;
    while (size >= 1024 && unitIndex < units.length - 1) {
      size /= 1024;
      unitIndex++;
    }
    return `${size.toFixed(2)} ${units[unitIndex]}`;
  };

  const getStatusColor = (status) => {
    const colors = {
      completed: '#22c55e',
      in_progress: '#f59e0b',
      failed: '#dc2626',
    };
    return colors[status] || '#6b7280';
  };

  if (loading) {
    return (
      <div className="backup-panel-loading">
        <div className="loading-spinner" />
        <p>Loading backups...</p>
      </div>
    );
  }

  return (
    <div className="backup-panel-container">
      <div className="backup-panel-header">
        <h1>Backup Management</h1>
        <button
          className="create-backup-btn"
          onClick={handleCreateBackup}
          disabled={creating}
        >
          {creating ? 'Creating...' : 'Create Backup'}
        </button>
      </div>

      {error && <div className="backup-error-banner">{error}</div>}
      {success && <div className="backup-success-banner">{success}</div>}

      <div className="backup-list">
        {backups.length === 0 ? (
          <div className="empty-state">No backups available</div>
        ) : (
          <table className="backup-table">
            <thead>
              <tr>
                <th>Name</th>
                <th>Created</th>
                <th>Size</th>
                <th>Status</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              {backups.map((backup) => (
                <tr key={backup.id}>
                  <td>{backup.name || `Backup ${backup.id}`}</td>
                  <td>{new Date(backup.created_at).toLocaleString()}</td>
                  <td>{formatFileSize(backup.size)}</td>
                  <td>
                    <span
                      className="status-badge"
                      style={{ backgroundColor: getStatusColor(backup.status) }}
                    >
                      {backup.status}
                    </span>
                  </td>
                  <td>
                    <button
                      className="restore-btn"
                      onClick={() => handleRestore(backup)}
                      disabled={restoring === backup.id || backup.status !== 'completed'}
                    >
                      {restoring === backup.id ? 'Restoring...' : 'Restore'}
                    </button>
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        )}
      </div>
    </div>
  );
};

export default BackupPanel;
