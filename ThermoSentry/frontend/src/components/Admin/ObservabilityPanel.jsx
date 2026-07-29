import { useState, useEffect, useCallback } from 'react';
import { getObservability } from '../../api/admin';

const REFRESH_INTERVAL = 30000;

const ObservabilityPanel = () => {
  const [metrics, setMetrics] = useState(null);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState(null);
  const [lastRefresh, setLastRefresh] = useState(null);

  const loadMetrics = useCallback(async () => {
    try {
      setError(null);
      const data = await getObservability();
      setMetrics(data);
      setLastRefresh(new Date());
    } catch (err) {
      console.error('Failed to load observability metrics:', err);
      setError('Failed to load metrics');
    } finally {
      setLoading(false);
    }
  }, []);

  useEffect(() => {
    loadMetrics();
    const interval = setInterval(loadMetrics, REFRESH_INTERVAL);
    return () => clearInterval(interval);
  }, [loadMetrics]);

  const getPercentileColor = (value) => {
    if (value < 100) return '#22c55e';
    if (value < 500) return '#f59e0b';
    return '#dc2626';
  };

  const getPoolStatusColor = (utilization) => {
    if (utilization < 70) return '#22c55e';
    if (utilization < 90) return '#f59e0b';
    return '#dc2626';
  };

  const formatNumber = (num) => {
    if (num === null || num === undefined) return 'N/A';
    return num.toLocaleString();
  };

  if (loading && !metrics) {
    return (
      <div className="observability-loading">
        <div className="loading-spinner" />
        <p>Loading metrics...</p>
      </div>
    );
  }

  return (
    <div className="observability-panel-container">
      <div className="observability-header">
        <h1>System Observability</h1>
        <div className="header-info">
          {lastRefresh && (
            <span className="last-refresh">
              Last updated: {lastRefresh.toLocaleTimeString()}
            </span>
          )}
          <span className="refresh-indicator">Auto-refresh: 30s</span>
        </div>
      </div>

      {error && <div className="observability-error-banner">{error}</div>}

      <div className="metrics-grid">
        <div className="metrics-card">
          <h2>API Latency Percentiles</h2>
          <div className="percentile-grid">
            <div className="percentile-item">
              <span className="percentile-label">P50</span>
              <span
                className="percentile-value"
                style={{ color: getPercentileColor(metrics?.api_latency?.p50) }}
              >
                {formatNumber(metrics?.api_latency?.p50)}ms
              </span>
            </div>
            <div className="percentile-item">
              <span className="percentile-label">P90</span>
              <span
                className="percentile-value"
                style={{ color: getPercentileColor(metrics?.api_latency?.p90) }}
              >
                {formatNumber(metrics?.api_latency?.p90)}ms
              </span>
            </div>
            <div className="percentile-item">
              <span className="percentile-label">P95</span>
              <span
                className="percentile-value"
                style={{ color: getPercentileColor(metrics?.api_latency?.p95) }}
              >
                {formatNumber(metrics?.api_latency?.p95)}ms
              </span>
            </div>
            <div className="percentile-item">
              <span className="percentile-label">P99</span>
              <span
                className="percentile-value"
                style={{ color: getPercentileColor(metrics?.api_latency?.p99) }}
              >
                {formatNumber(metrics?.api_latency?.p99)}ms
              </span>
            </div>
          </div>
        </div>

        <div className="metrics-card">
          <h2>Job Queue</h2>
          <div className="queue-info">
            <div className="queue-item">
              <span className="queue-label">Pending Jobs</span>
              <span className="queue-value">{formatNumber(metrics?.job_queue?.pending)}</span>
            </div>
            <div className="queue-item">
              <span className="queue-label">Processing</span>
              <span className="queue-value">{formatNumber(metrics?.job_queue?.processing)}</span>
            </div>
            <div className="queue-item">
              <span className="queue-label">Failed (24h)</span>
              <span className="queue-value failed">{formatNumber(metrics?.job_queue?.failed_24h)}</span>
            </div>
            <div className="queue-item">
              <span className="queue-label">Queue Depth</span>
              <span className="queue-value">{formatNumber(metrics?.job_queue?.depth)}</span>
            </div>
          </div>
        </div>

        <div className="metrics-card">
          <h2>Database Connection Pool</h2>
          <div className="pool-info">
            <div className="pool-item">
              <span className="pool-label">Active Connections</span>
              <span className="pool-value">{formatNumber(metrics?.db_pool?.active)}</span>
            </div>
            <div className="pool-item">
              <span className="pool-label">Idle Connections</span>
              <span className="pool-value">{formatNumber(metrics?.db_pool?.idle)}</span>
            </div>
            <div className="pool-item">
              <span className="pool-label">Total Connections</span>
              <span className="pool-value">{formatNumber(metrics?.db_pool?.total)}</span>
            </div>
            <div className="pool-item">
              <span className="pool-label">Utilization</span>
              <span
                className="pool-value"
                style={{ color: getPoolStatusColor(metrics?.db_pool?.utilization || 0) }}
              >
                {metrics?.db_pool?.utilization?.toFixed(1) || 0}%
              </span>
            </div>
          </div>
          <div className="pool-bar">
            <div
              className="pool-bar-fill"
              style={{
                width: `${metrics?.db_pool?.utilization || 0}%`,
                backgroundColor: getPoolStatusColor(metrics?.db_pool?.utilization || 0),
              }}
            />
          </div>
        </div>

        <div className="metrics-card">
          <h2>System Status</h2>
          <div className="system-info">
            <div className="system-item">
              <span className="system-label">Uptime</span>
              <span className="system-value">{metrics?.system?.uptime || 'N/A'}</span>
            </div>
            <div className="system-item">
              <span className="system-label">CPU Usage</span>
              <span className="system-value">{metrics?.system?.cpu_usage?.toFixed(1) || 0}%</span>
            </div>
            <div className="system-item">
              <span className="system-label">Memory Usage</span>
              <span className="system-value">{metrics?.system?.memory_usage?.toFixed(1) || 0}%</span>
            </div>
            <div className="system-item">
              <span className="system-label">Disk Usage</span>
              <span className="system-value">{metrics?.system?.disk_usage?.toFixed(1) || 0}%</span>
            </div>
          </div>
        </div>
      </div>
    </div>
  );
};

export default ObservabilityPanel;
