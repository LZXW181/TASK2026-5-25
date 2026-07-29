import { useState, useEffect } from 'react';
import ObservabilityPanel from '../components/Admin/ObservabilityPanel';
import LoadingSpinner from '../components/common/LoadingSpinner';
import { getSystemHealth, getPerformanceMetrics } from '../api/admin';
import './ObservabilityPage.css';

const ObservabilityPage = () => {
  const [health, setHealth] = useState(null);
  const [metrics, setMetrics] = useState(null);
  const [loading, setLoading] = useState(true);
  const [activeTab, setActiveTab] = useState('health');

  useEffect(() => {
    loadData();
  }, []);

  const loadData = async () => {
    try {
      setLoading(true);
      const [healthData, metricsData] = await Promise.all([
        getSystemHealth(),
        getPerformanceMetrics(),
      ]);

      setHealth(healthData);
      setMetrics(metricsData);
    } catch (error) {
      console.error('Failed to load observability data:', error);
    } finally {
      setLoading(false);
    }
  };

  const getStatusColor = (status) => {
    const colors = {
      healthy: '#22c55e',
      degraded: '#f59e0b',
      unhealthy: '#dc2626',
    };
    return colors[status] || '#6b7280';
  };

  return (
    <div className="observability-page">
      <div className="page-header">
        <h1>Observability</h1>
        <button onClick={loadData} className="refresh-btn">
          Refresh
        </button>
      </div>

      {loading ? (
        <div className="loading-container">
          <LoadingSpinner size="large" message="Loading system data..." />
        </div>
      ) : (
        <>
          <div className="system-status-bar">
            <div className="status-indicator">
              <span
                className="status-dot"
                style={{ backgroundColor: getStatusColor(health?.status) }}
              />
              <span className="status-text">
                System Status: {health?.status || 'Unknown'}
              </span>
            </div>
            <span className="last-updated">
              Last updated: {new Date().toLocaleTimeString()}
            </span>
          </div>

          <div className="observability-tabs">
            <button
              className={`tab-btn ${activeTab === 'health' ? 'active' : ''}`}
              onClick={() => setActiveTab('health')}
            >
              System Health
            </button>
            <button
              className={`tab-btn ${activeTab === 'metrics' ? 'active' : ''}`}
              onClick={() => setActiveTab('metrics')}
            >
              Performance Metrics
            </button>
          </div>

          <div className="observability-content">
            {activeTab === 'health' && (
              <div className="health-section">
                {health && (
                  <div className="health-grid">
                    <div className="health-card">
                      <h3>Database</h3>
                      <span
                        className="health-status"
                        style={{ color: getStatusColor(health.database) }}
                      >
                        {health.database}
                      </span>
                    </div>
                    <div className="health-card">
                      <h3>API Server</h3>
                      <span
                        className="health-status"
                        style={{ color: getStatusColor(health.api) }}
                      >
                        {health.api}
                      </span>
                    </div>
                    <div className="health-card">
                      <h3>WebSocket</h3>
                      <span
                        className="health-status"
                        style={{ color: getStatusColor(health.websocket) }}
                      >
                        {health.websocket}
                      </span>
                    </div>
                    <div className="health-card">
                      <h3>Scheduler</h3>
                      <span
                        className="health-status"
                        style={{ color: getStatusColor(health.scheduler) }}
                      >
                        {health.scheduler}
                      </span>
                    </div>
                  </div>
                )}
              </div>
            )}

            {activeTab === 'metrics' && (
              <div className="metrics-section">
                <ObservabilityPanel metrics={metrics} />
              </div>
            )}
          </div>
        </>
      )}
    </div>
  );
};

export default ObservabilityPage;