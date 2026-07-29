import { useState, useEffect } from 'react';
import { Line } from 'react-chartjs-2';
import {
  Chart as ChartJS,
  CategoryScale,
  LinearScale,
  PointElement,
  LineElement,
  Tooltip,
  Legend,
  Filler,
} from 'chart.js';
import { format } from 'date-fns';

ChartJS.register(CategoryScale, LinearScale, PointElement, LineElement, Tooltip, Legend, Filler);

const TIME_WINDOWS = [
  { label: '1h', minutes: 60 },
  { label: '6h', minutes: 360 },
  { label: '24h', minutes: 1440 },
  { label: '7d', minutes: 10080 },
  { label: '30d', minutes: 43200 },
];

const TEMP_RANGES = {
  cold: { min: -20, max: 15, color: '#3b82f6', label: 'Cold' },
  normal: { min: 15, max: 27, color: '#22c55e', label: 'Normal' },
  warm: { min: 27, max: 35, color: '#f59e0b', label: 'Warm' },
  hot: { min: 35, max: 60, color: '#ef4444', label: 'Hot' },
};

const getTempColor = (temp) => {
  if (temp < TEMP_RANGES.cold.max) return TEMP_RANGES.cold.color;
  if (temp < TEMP_RANGES.normal.max) return TEMP_RANGES.normal.color;
  if (temp < TEMP_RANGES.warm.max) return TEMP_RANGES.warm.color;
  return TEMP_RANGES.hot.color;
};

const TemperatureTrend = ({ sensorId, fetchReadings, timeWindow = '1h' }) => {
  const [data, setData] = useState({ labels: [], datasets: [] });
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState(null);
  const [selectedWindow, setSelectedWindow] = useState(timeWindow);

  useEffect(() => {
    loadTrendData();
  }, [sensorId, selectedWindow]);

  const loadTrendData = async () => {
    if (!sensorId) return;
    try {
      setLoading(true);
      setError(null);
      const windowConfig = TIME_WINDOWS.find((w) => w.label === selectedWindow);
      const readings = await fetchReadings(sensorId, { minutes: windowConfig.minutes });
      setData(buildChartData(readings));
    } catch (err) {
      setError(err.message || 'Failed to load temperature data');
    } finally {
      setLoading(false);
    }
  };

  const buildChartData = (readings) => {
    if (!readings?.length) {
      return { labels: [], datasets: [] };
    }

    const colors = readings.map((r) => getTempColor(r.temperature));
    const borderColors = readings.map((r) => getTempColor(r.temperature));

    return {
      labels: readings.map((r) => format(new Date(r.timestamp), 'MM/dd HH:mm')),
      datasets: [
        {
          label: 'Temperature (\u00B0F)',
          data: readings.map((r) => r.temperature),
          borderColor: borderColors,
          backgroundColor: colors.map((c) => c + '33'),
          pointBackgroundColor: colors,
          pointBorderColor: colors,
          pointRadius: 3,
          pointHoverRadius: 6,
          tension: 0.3,
          fill: true,
        },
      ],
    };
  };

  const chartOptions = {
    responsive: true,
    maintainAspectRatio: false,
    interaction: { mode: 'index', intersect: false },
    plugins: {
      legend: { display: false },
      tooltip: {
        mode: 'index',
        intersect: false,
        callbacks: {
          label: (ctx) => `Temperature: ${ctx.parsed.y.toFixed(1)} \u00B0F`,
        },
      },
    },
    scales: {
      x: {
        display: true,
        title: { display: true, text: 'Time' },
        ticks: { maxTicksLimit: 10 },
      },
      y: {
        display: true,
        title: { display: true, text: 'Temperature (\u00B0F)' },
      },
    },
  };

  return (
    <div className="temperature-trend">
      <div className="chart-header">
        <h3>Temperature Trend</h3>
        <div className="time-window-selector">
          {TIME_WINDOWS.map((w) => (
            <button
              key={w.label}
              className={`time-btn ${selectedWindow === w.label ? 'active' : ''}`}
              onClick={() => setSelectedWindow(w.label)}
            >
              {w.label}
            </button>
          ))}
        </div>
      </div>
      <div className="chart-legend">
        {Object.values(TEMP_RANGES).map((range) => (
          <span key={range.label} className="legend-item">
            <span className="legend-dot" style={{ backgroundColor: range.color }} />
            {range.label}
          </span>
        ))}
      </div>
      <div className="chart-container" style={{ height: 300 }}>
        {loading ? (
          <div className="loading-spinner" />
        ) : error ? (
          <div className="error-message">{error}</div>
        ) : (
          <Line data={data} options={chartOptions} />
        )}
      </div>
    </div>
  );
};

export default TemperatureTrend;
