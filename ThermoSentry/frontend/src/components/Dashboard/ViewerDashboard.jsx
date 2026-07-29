import { useState, useEffect } from 'react';
import { useNavigate } from 'react-router-dom';
import { useAuth } from '../../context/AuthContext';
import { getZones } from '../../api/zones';
import { getAlerts } from '../../api/alerts';
import { getThermalColor, getThermalLabel } from '../../utils/thermal';
import './Dashboard.css';

const ViewerDashboard = () => {
  const { user } = useAuth();
  const navigate = useNavigate();
  const [zones, setZones] = useState([]);
  const [activeAlerts, setActiveAlerts] = useState([]);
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

      setZones(zonesData || []);
      setActiveAlerts(alertsData || []);
    } catch (error) {
      console.error('Failed to load dashboard data:', error);
    } finally {
      setLoading(false);
    }
  };

  const getZoneTemperatureStatus = (zone) => {
    const avgTemp = zone.avg_temperature;
    if (avgTemp === null || avgTemp === undefined) return { color: '#6b7280', label: 'No Data' };
    return {
      color: getThermalColor(avgTemp),
      label: getThermalLabel(avgTemp),
      value: avgTemp,
    };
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

  if (loading) {
    return (
      <div className="dashboard-loading">
        <div className="loading-spinner" />
        <p>Loading dashboard data...</p>
      </div>
    );
  }

  return (
    <div className="dashboard viewer-dashboard">
      <div className="dashboard-header">
        <h1>Monitoring Dashboard</h1>
        <p className="dashboard-subtitle">Read-only facility overview</p>
      </div>

      <div className="dashboard-grid">
        <div className="dashboard-section overview-section">
          <div className="section-header">
            <h2>Facility Overview</h2>
          </div>
          <div className="overview-stats">
            <div className="overview-stat">
              <span className="overview-value">{zones.length}</span>
              <span className="overview-label">Zones</span>
            </div>
            <div className="overview-stat">
              <span className="overview-value">
                {zones.reduce((sum, zone) => sum + (zone.rack_count || 0), 0)}
              </span>
              <span className="overview-label">Racks</span>
            </div>
            <div className="overview-stat">
              <span className="overview-value">{activeAlerts.length}</span>
              <span className="overview-label">Active Alerts</span>
            </div>
          </div>
        </div>

        <div className="dashboard-section zones-section">
          <div className="section-header">
            <h2>Zone Temperature Summary</h2>
          </div>
          <div className="zones-grid">
            {zones.length === 0 ? (
              <div className="empty-state">No zones available</div>
            ) : (
              zones.map((zone) => {
                const tempStatus = getZoneTemperatureStatus(zone);
                return (
                  <div
                    key={zone.id}
                    className="zone-card read-only"
                    onClick={() => navigate(`/zones/${zone.id}`)}
                  >
                    <div className="zone-header">
                      <span className="zone-name">{zone.name}</span>
                      <span
                        className="zone-status"
                        style={{ backgroundColor: tempStatus.color }}
                      />
                    </div>
                    <div className="zone-temperature">
                      <span className="temp-value">
                        {tempStatus.value != null ? `${tempStatus.value.toFixed(1)}` : '--'}
                      </span>
                      <span className="temp-unit">C</span>
                    </div>
                    <div className="zone-status-text">
                      {tempStatus.label}
                    </div>
                  </div>
                );
              })
            )}
          </div>
        </div>

        <div className="dashboard-section alerts-section">
          <div className="section-header">
            <h2>Active Alerts</h2>
          </div>
          <div className="alerts-list">
            {activeAlerts.length === 0 ? (
              <div className="empty-state">No active alerts</div>
            ) : (
              activeAlerts.slice(0, 8).map((alert) => (
                <div key={alert.id} className="alert-item read-only">
                  <div className="alert-severity" style={{
                    backgroundColor: getSeverityColor(alert.severity)
                  }} />
                  <div className="alert-content">
                    <p className="alert-message">{alert.message}</p>
                    <div className="alert-meta">
                      <span className="alert-zone">{alert.zone?.name}</span>
                      <span className="alert-time">
                        {new Date(alert.created_at).toLocaleString()}
                      </span>
                    </div>
                  </div>
                </div>
              ))
            )}
          </div>
        </div>
      </div>

      <div className="dashboard-footer">
        <p className="read-only-notice">
          You have read-only access. Contact an administrator for modification permissions.
        </p>
      </div>
    </div>
  );
};

export default ViewerDashboard;