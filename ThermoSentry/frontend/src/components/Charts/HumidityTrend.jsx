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

const HumidityTrend = ({ sensorId, fetchReadings, timeWindow = '1h' }) => {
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
      setError(err.message || 'Failed to load humidity data');
    } finally {
      setLoading(false);
    }
  };

  const buildChartData = (readings) => {
    if (!readings?.length) {
      return { labels: [], datasets: [] };
    }

    return {
      labels: readings.map((r) => format(new Date(r.timestamp), 'MM/dd HH:mm')),
      datasets: [
        {
          label: 'Humidity (% RH)',
          data: readings.map((r) => Math.min(100, Math.max(0, r.humidity))),
          borderColor: '#8b5cf6',
          backgroundColor: 'rgba(139, 92, 246, 0.1)',
          pointBackgroundColor: '#8b5cf6',
          pointBorderColor: '#8b5cf6',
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
          label: (ctx) => `Humidity: ${ctx.parsed.y.toFixed(1)} % RH`,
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
        min: 0,
        max: 100,
        title: { display: true, text: 'Humidity (% RH)' },
      },
    },
  };

  return (
    <div className="humidity-trend">
      <div className="chart-header">
        <h3>Humidity Trend</h3>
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

export default HumidityTrend;
