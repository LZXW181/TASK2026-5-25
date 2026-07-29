import { useState, useEffect } from 'react';
import { useNavigate } from 'react-router-dom';
import { useAuth } from '../../context/AuthContext';
import { getZones } from '../../api/zones';
import { getAlerts } from '../../api/alerts';
import { getThermalColor, getThermalLabel } from '../../utils/thermal';
import './Dashboard.css';

const EngineerDashboard = () => {
  const { user } = useAuth();
  const navigate = useNavigate();
  const [zones, setZones] = useState([]);
  const [activeAlerts, setActiveAlerts] = useState([]);
  const [recentReadings, setRecentReadings] = useState([]);
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    loadDashboardData();
  }, []);

  const loadDashboardData = async () => {
    try {
      setLoading(true);
      const [zonesData, alertsData] = await Promise.all([
        getZones(),
        getAlerts({ status: 'active', limit: 5 }),
      ]);

      setZones(zonesData || []);
      setActiveAlerts(alertsData || []);

      const latestReadings = zonesData
        .flatMap((zone) => {
          return (zone.racks || []).flatMap((rack) => {
            return (rack.sensors || []).map((sensor) => ({
              id: sensor.id,
              name: sensor.name,
              temperature: sensor.latest_reading?.temperature,
              rack: rack.name,
              zone: zone.name,
              timestamp: sensor.latest_reading?.timestamp,
            }));
          });
        })
        .sort((a, b) => new Date(b.timestamp) - new Date(a.timestamp))
        .slice(0, 10);

      setRecentReadings(latestReadings);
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

  if (loading) {
    return (
      <div className="dashboard-loading">
        <div className="loading-spinner" />
        <p>Loading dashboard data...</p>
      </div>
    );
  }

  return (
    <div className="dashboard engineer-dashboard">
      <div className="dashboard-header">
        <h1>Engineer Dashboard</h1>
        <p className="dashboard-subtitle">Facility monitoring and management</p>
      </div>

      <div className="dashboard-grid">
        <div className="dashboard-section zones-section">
          <div className="section-header">
            <h2>Zone Overview</h2>
            <button className="view-all-btn" onClick={() => navigate('/zones')}>
              View All
            </button>
          </div>
          <div className="zones-grid">
            {zones.length === 0 ? (
              <div className="empty-state">No zones configured</div>
            ) : (
              zones.slice(0, 4).map((zone) => {
                const tempStatus = getZoneTemperatureStatus(zone);
                return (
                  <div
                    key={zone.id}
                    className="zone-card"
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
                    <div className="zone-stats">
                      <span>{zone.rack_count} racks</span>
                      <span>{zone.sensors?.length || 0} sensors</span>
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
            <button className="view-all-btn" onClick={() => navigate('/alerts')}>
              View All
            </button>
          </div>
          <div className="alerts-list">
            {activeAlerts.length === 0 ? (
              <div className="empty-state">No active alerts</div>
            ) : (
              activeAlerts.map((alert) => (
                <div key={alert.id} className="alert-item">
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

        <div className="dashboard-section readings-section">
          <div className="section-header">
            <h2>Recent Sensor Readings</h2>
          </div>
          <div className="readings-list">
            {recentReadings.length === 0 ? (
              <div className="empty-state">No recent readings</div>
            ) : (
              recentReadings.map((reading) => (
                <div key={reading.id} className="reading-item">
                  <div className="reading-info">
                    <span className="reading-sensor">{reading.name}</span>
                    <span className="reading-location">{reading.rack} - {reading.zone}</span>
                  </div>
                  <div className="reading-temperature">
                    <span
                      className="temp-badge"
                      style={{
                        backgroundColor: getThermalColor(reading.temperature) + '20',
                        color: getThermalColor(reading.temperature),
                      }}
                    >
                      {reading.temperature != null ? `${reading.temperature.toFixed(1)}C` : '--'}
                    </span>
                    <span className="reading-time">
                      {reading.timestamp ? new Date(reading.timestamp).toLocaleTimeString() : ''}
                    </span>
                  </div>
                </div>
              ))
            )}
          </div>
        </div>

        <div className="dashboard-section actions-section">
          <div className="section-header">
            <h2>Quick Actions</h2>
          </div>
          <div className="actions-grid">
            <button
              className="action-btn"
              onClick={() => navigate('/import')}
            >
              <span className="action-icon">📤</span>
              <span className="action-label">Import CSV</span>
            </button>

            <button
              className="action-btn"
              onClick={() => navigate('/reports/new')}
            >
              <span className="action-icon">📊</span>
              <span className="action-label">Generate Report</span>
            </button>

            <button
              className="action-btn"
              onClick={() => navigate('/sensors')}
            >
              <span className="action-icon">📡</span>
              <span className="action-label">Manage Sensors</span>
            </button>

            <button
              className="action-btn"
              onClick={() => navigate('/equipment')}
            >
              <span className="action-icon">🔧</span>
              <span className="action-label">Equipment List</span>
            </button>
          </div>
        </div>
      </div>
    </div>
  );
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

export default EngineerDashboard;