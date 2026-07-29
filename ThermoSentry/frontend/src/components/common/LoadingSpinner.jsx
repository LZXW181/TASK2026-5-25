import './LoadingSpinner.css';

const LoadingSpinner = ({ size = 'medium', color = '#3b82f6', message = '' }) => {
  const sizeClass = `spinner-${size}`;

  return (
    <div className="loading-spinner-container">
      <div
        className={`loading-spinner ${sizeClass}`}
        style={{ borderTopColor: color }}
      />
      {message && <p className="loading-message">{message}</p>}
    </div>
  );
};

export default LoadingSpinner;