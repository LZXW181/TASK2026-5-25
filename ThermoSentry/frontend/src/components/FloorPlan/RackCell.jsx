import { interpolateTemperatureColor, getThermalLabel } from '../../utils/thermal';
import './RackCell.css';

const RackCell = ({ rack, onClick }) => {
  const temperature = rack.temperature;
  const bgColor = interpolateTemperatureColor(temperature);
  const thermalLabel = getThermalLabel(temperature);

  const handleClick = (e) => {
    e.stopPropagation();
    onClick?.(rack);
  };

  return (
    <div
      className="rack-cell"
      onClick={handleClick}
      style={{ backgroundColor: bgColor }}
      title={`${rack.name}: ${temperature != null ? `${temperature.toFixed(1)} C (${thermalLabel})` : 'No data'}`}
    >
      <span className="rack-name">{rack.name}</span>
      {temperature != null && (
        <span className="rack-temp">{temperature.toFixed(1)}</span>
      )}
    </div>
  );
};

export default RackCell;
