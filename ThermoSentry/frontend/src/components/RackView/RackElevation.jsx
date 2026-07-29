import { useState, useEffect } from 'react';
import { Line } from 'react-chartjs-2';
import { getSensorReadings } from '../../api/sensors';
import SensorIndicator from './SensorIndicator';
import './RackElevation.css';

const SENSOR_POSITIONS = ['Top', 'Upper-Mid', 'Mid-Upper', 'Mid-Lower', 'Lower-Mid', 'Bottom'];

const RackElevation = ({ rack, zone, onClose }) => {
  const [selectedSensor, setSelectedSensor] = useState(null);
  const [sensorData, setSensorData] = useState({});
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState(null);

  useEffect(() => {
    if (rack?.sensors) {
      rack.sensors.forEach((sensor) => {
        fetchSensorData(sensor.id);
      });
    }
  }, [rack]);

  const fetchSensorData = async (sensorId) => {
    try {
      setLoading(true);
      const data = await getSensorReadings(sensorId, { limit: 50 });
      setSensorData((prev) => ({ ...prev, [sensorId]: data }));
    } catch (err) {
      setError(err.message || 'Failed to load sensor data');
    } finally {
      setLoading(false);
    }
  };

  const handleSensorClick = (sensor) => {
    setSelectedSensor(sensor);
  };

  const handleCloseModal = () => {
    setSelectedSensor(null);
  };

  const celsiusToFahrenheit = (celsius) => {
    return (celsius * 9) / 5 + 32;
  };

  const getChartData = (sensorId) => {
    const readings = sensorData[sensorId] || [];
    return {
      labels: readings.map((r) => new Date(r.timestamp).toLocaleTimeString()),
      datasets: [
        {
          label: 'Temperature (F)',
          data: readings.map((r) => celsiusToFahrenheit(r.temperature)),
          borderColor: '#3b82f6',
          backgroundColor: 'rgba(59, 130, 246, 0.1)',
          tension: 0.4,
          fill: true,
        },
      ],
    };
  };

  const chartOptions = {
    responsive: true,
    maintainAspectRatio: false,
    plugins: {
      legend: {
        display: false,
      },
      tooltip: {
        mode: 'index',
        intersect: false,
      },
    },
    scales: {
      x: {
        display: true,
        title: {
          display: true,
          text: 'Time',
        },
      },
      y: {
        display: true,
        title: {
          display: true,
          text: 'Temperature (F)',
        },
      },
    },
  };

  return (
    <div className="rack-elevation-overlay">
      <div className="rack-elevation-modal">
        <div className="rack-elevation-header">
          <div className="rack-info">
            <h2 className="rack-name">{rack.name}</h2>
            <p className="rack-zone">Zone: {zone?.name || 'Unknown'}</p>
          </div>
          <button className="close-button" onClick={onClose}>
            ×
          </button>
        </div>

        <div className="rack-elevation-content">
          <div className="rack-visual">
            <div className="rack-frame">
              {SENSOR_POSITIONS.map((position, index) => {
                const sensor = rack.sensors?.[index];
                return (
                  <div key={position} className="rack-slot">
                    <SensorIndicator
                      temperature={sensor?.temperature}
                      position={position}
                      onClick={() => sensor && handleSensorClick(sensor)}
                      unit="C"
                    />
                  </div>
                );
              })}
            </div>
          </div>

          {selectedSensor && (
            <div className="sensor-trend-panel">
              <div className="trend-header">
                <h3>Sensor Trend: {selectedSensor.position || `Sensor ${selectedSensor.id}`}</h3>
                <button className="close-trend" onClick={handleCloseModal}>
                  ×
                </button>
              </div>
              <div className="trend-chart">
                {loading ? (
                  <div className="loading-spinner" />
                ) : error ? (
                  <div className="error-message">{error}</div>
                ) : (
                  <Line data={getChartData(selectedSensor.id)} options={chartOptions} />
                )}
              </div>
            </div>
          )}
        </div>
      </div>
    </div>
  );
};

export default RackElevation;