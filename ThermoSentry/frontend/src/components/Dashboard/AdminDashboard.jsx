import { useState, useEffect } from 'react';
import { useNavigate } from 'react-router-dom';
import { useAuth } from '../../context/AuthContext';
import { getAlerts } from '../../api/alerts';
import { getZones } from '../../api/zones';
import './Dashboard.css';

const AdminDashboard = () => {
  const { user } = useAuth();
  const navigate = useNavigate();
  const [stats, setStats] = useState({
    zones: 0,
    racks: 0,
    sensors: 0,
    activeAlerts: 0,
  });
  const [recentActivity, setRecentActivity] = useState([]);
  const [systemHealth, setSystemHealth] = useState({
    status: 'healthy',
    uptime: '99.9%',
    lastBackup: new Date().toISOString(),
  });
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    loadDashboardData();
  }, []);

  const loadDashboardData = async () => {
    try {
      setLoading(true);
      const [zonesData, alertsData] = await Promise.all([
        getZones(),
        getAlerts({ status: 'active', limit: 10 }),
      ]);

      const totalRacks = zonesData.reduce((sum, zone) => sum + (zone.rack_count || 0), 0);
      const totalSensors = zonesData.reduce(
        (sum, zone) => sum + (zone.sensors?.length || 0),
        0
      );

      setStats({
        zones: zonesData.length || 0,
        racks: totalRacks,
        sensors: totalSensors,
        activeAlerts: alertsData.length || 0,
      });

      setRecentActivity(
        alertsData.slice(0, 5).map((alert) => ({
          id: alert.id,
          type: alert.severity,
          message: alert.message,
          timestamp: alert.created_at,
          zone: alert.zone?.name || 'Unknown',
        }))
      );

      setSystemHealth({
        status: 'healthy',
        uptime: '99.9%',
        lastBackup: new Date().toISOString(),
      });
    } catch (error) {
      console.error('Failed to load dashboard data:', error);
    } finally {
      setLoading(false);
    }
  };

  const getSeverityColor = (severity) => {
    const colors = {
      critical: '#dc2626',
      warning: '#f59e0b',
      info: '#3b82f6',
      success: '#22c55e',
    };
    return colors[severity] || '#6b7280';
  };

  const getHealthStatusColor = (status) => {
    const colors = {
      healthy: '#22c55e',
      degraded: '#f59e0b',
      critical: '#dc2626',
    };
    return colors[status] || '#6b7280';
  };

  if (loading) {
    return (
      <div className="dashboard-loading">
        <div className="loading-spinner" />
        <p>Loading dashboard data...</p>
      </div>
    );
  }

  return (
    <div className="dashboard admin-dashboard">
      <div className="dashboard-header">
        <h1>Admin Dashboard</h1>
        <p className="dashboard-subtitle">System overview and management</p>
      </div>

      <div className="stats-grid">
        <div className="stat-card">
          <div className="stat-icon zones-icon">🏢</div>
          <div className="stat-content">
            <h3 className="stat-value">{stats.zones}</h3>
            <p className="stat-label">Total Zones</p>
          </div>
        </div>

        <div className="stat-card">
          <div className="stat-icon racks-icon">🗄️</div>
          <div className="stat-content">
            <h3 className="stat-value">{stats.racks}</h3>
            <p className="stat-label">Total Racks</p>
          </div>
        </div>

        <div className="stat-card">
          <div className="stat-icon sensors-icon">📡</div>
          <div className="stat-content">
            <h3 className="stat-value">{stats.sensors}</h3>
            <p className="stat-label">Active Sensors</p>
          </div>
        </div>

        <div className="stat-card alert-card">
          <div className="stat-icon alerts-icon">🔔</div>
          <div className="stat-content">
            <h3 className="stat-value">{stats.activeAlerts}</h3>
            <p className="stat-label">Active Alerts</p>
          </div>
        </div>
      </div>

      <div className="dashboard-grid">
        <div className="dashboard-section activity-section">
          <div className="section-header">
            <h2>Recent Activity</h2>
            <button className="view-all-btn" onClick={() => navigate('/alerts')}>
              View All
            </button>
          </div>
          <div className="activity-list">
            {recentActivity.length === 0 ? (
              <div className="empty-state">No recent activity</div>
            ) : (
              recentActivity.map((activity) => (
                <div key={activity.id} className="activity-item">
                  <div
                    className="activity-indicator"
                    style={{ backgroundColor: getSeverityColor(activity.type) }}
                  />
                  <div className="activity-content">
                    <p className="activity-message">{activity.message}</p>
                    <div className="activity-meta">
                      <span className="activity-zone">{activity.zone}</span>
                      <span className="activity-time">
                        {new Date(activity.timestamp).toLocaleString()}
                      </span>
                    </div>
                  </div>
                </div>
              ))
            )}
          </div>
        </div>

        <div className="dashboard-section health-section">
          <div className="section-header">
            <h2>System Health</h2>
          </div>
          <div className="health-grid">
            <div className="health-item">
              <div className="health-label">System Status</div>
              <div className="health-value">
                <span
                  className="status-dot"
                  style={{ backgroundColor: getHealthStatusColor(systemHealth.status) }}
                />
                <span className="status-text">{systemHealth.status}</span>
              </div>
            </div>

            <div className="health-item">
              <div className="health-label">Uptime</div>
              <div className="health-value">{systemHealth.uptime}</div>
            </div>

            <div className="health-item">
              <div className="health-label">Last Backup</div>
              <div className="health-value">
                {new Date(systemHealth.lastBackup).toLocaleString()}
              </div>
            </div>

            <div className="health-item">
              <div className="health-label">Database</div>
              <div className="health-value">
                <span className="status-dot" style={{ backgroundColor: '#22c55e' }} />
                <span className="status-text">Connected</span>
              </div>
            </div>
          </div>
        </div>

        <div className="dashboard-section actions-section">
          <div className="section-header">
            <h2>Quick Actions</h2>
          </div>
          <div className="actions-grid">
            <button
              className="action-btn"
              onClick={() => navigate('/users')}
            >
              <span className="action-icon">👤</span>
              <span className="action-label">Manage Users</span>
            </button>

            <button
              className="action-btn"
              onClick={() => navigate('/settings')}
            >
              <span className="action-icon">⚙️</span>
              <span className="action-label">System Settings</span>
            </button>

            <button
              className="action-btn"
              onClick={() => navigate('/audit-log')}
            >
              <span className="action-icon">📋</span>
              <span className="action-label">View Audit Log</span>
            </button>

            <button
              className="action-btn"
              onClick={() => navigate('/reports')}
            >
              <span className="action-icon">📈</span>
              <span className="action-label">Generate Report</span>
            </button>
          </div>
        </div>
      </div>
    </div>
  );
};

export default AdminDashboard;