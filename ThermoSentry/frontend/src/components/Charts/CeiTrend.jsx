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

const CEI_THRESHOLD = 0.65;

const CeiTrend = ({ sensorId, fetchReadings, timeWindow = '1h' }) => {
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
      setError(err.message || 'Failed to load CEI data');
    } finally {
      setLoading(false);
    }
  };

  const buildChartData = (readings) => {
    if (!readings?.length) {
      return { labels: [], datasets: [] };
    }

    const ceiValues = readings.map((r) => r.cei ?? r.coolingEfficiency ?? 0);

    return {
      labels: readings.map((r) => format(new Date(r.timestamp), 'MM/dd HH:mm')),
      datasets: [
        {
          label: 'CEI',
          data: ceiValues,
          borderColor: (ctx) => {
            const value = ctx.parsed?.y;
            if (value == null) return '#f97316';
            return value < CEI_THRESHOLD ? '#ef4444' : '#22c55e';
          },
          backgroundColor: 'rgba(249, 115, 22, 0.1)',
          pointBackgroundColor: (ctx) => {
            const value = ctx.parsed?.y;
            if (value == null) return '#f97316';
            return value < CEI_THRESHOLD ? '#ef4444' : '#22c55e';
          },
          pointBorderColor: (ctx) => {
            const value = ctx.parsed?.y;
            if (value == null) return '#f97316';
            return value < CEI_THRESHOLD ? '#ef4444' : '#22c55e';
          },
          pointRadius: 3,
          pointHoverRadius: 6,
          tension: 0.3,
          fill: true,
        },
        {
          label: `Threshold (${CEI_THRESHOLD})`,
          data: readings.map(() => CEI_THRESHOLD),
          borderColor: '#ef4444',
          borderWidth: 2,
          borderDash: [6, 4],
          pointRadius: 0,
          pointHoverRadius: 0,
          fill: false,
        },
      ],
    };
  };

  const chartOptions = {
    responsive: true,
    maintainAspectRatio: false,
    interaction: { mode: 'index', intersect: false },
    plugins: {
      legend: {
        display: true,
        position: 'top',
        labels: {
          filter: (item) => item.datasetIndex === 0,
        },
      },
      tooltip: {
        mode: 'index',
        intersect: false,
        filter: (item) => item.datasetIndex === 0,
        callbacks: {
          label: (ctx) => {
            const val = ctx.parsed.y;
            const status = val < CEI_THRESHOLD ? ' (Below threshold)' : '';
            return `CEI: ${val.toFixed(3)}${status}`;
          },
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
        max: 1,
        title: { display: true, text: 'Cooling Efficiency Index' },
      },
    },
  };

  return (
    <div className="cei-trend">
      <div className="chart-header">
        <h3>Cooling Efficiency Index</h3>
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

export default CeiTrend;
