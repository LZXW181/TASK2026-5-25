import { useState } from 'react';
import { useAuth } from '../../context/AuthContext';
import { calculatePUE } from '../../api/pue';

const PueCalculator = () => {
  const { user } = useAuth();
  const [totalPower, setTotalPower] = useState('');
  const [itPower, setItPower] = useState('');
  const [result, setResult] = useState(null);
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState(null);

  const canView = user?.role === 'admin' || user?.role === 'facility_engineer';

  if (!canView) {
    return null;
  }

  const handleSubmit = async (e) => {
    e.preventDefault();
    const total = parseFloat(totalPower);
    const it = parseFloat(itPower);

    if (isNaN(total) || isNaN(it)) {
      setError('Please enter valid numbers');
      return;
    }

    if (total <= 0 || it <= 0) {
      setError('Power values must be greater than zero');
      return;
    }

    if (it > total) {
      setError('IT equipment power cannot exceed total facility power');
      return;
    }

    try {
      setLoading(true);
      setError(null);
      const pue = total / it;
      setResult({
        pue: pue.toFixed(2),
        totalPower: total,
        itPower: it,
        coolingPower: (total - it).toFixed(2),
        efficiency: ((1 - (pue - 1)) * 100).toFixed(1),
        flagged: pue > 1.6,
      });
    } catch (err) {
      console.error('Failed to calculate PUE:', err);
      setError('Failed to calculate PUE');
    } finally {
      setLoading(false);
    }
  };

  const handleReset = () => {
    setTotalPower('');
    setItPower('');
    setResult(null);
    setError(null);
  };

  return (
    <div className="pue-calculator-container">
      <div className="pue-calculator-header">
        <h1>PUE Calculator</h1>
        <p className="pue-subtitle">Power Usage Effectiveness Calculator</p>
      </div>

      <div className="pue-calculator-content">
        <form onSubmit={handleSubmit} className="pue-form">
          <div className="form-group">
            <label htmlFor="totalPower">Total Facility Power (kW)</label>
            <input
              type="number"
              id="totalPower"
              value={totalPower}
              onChange={(e) => setTotalPower(e.target.value)}
              placeholder="e.g., 1000"
              step="0.01"
              min="0"
              required
            />
          </div>

          <div className="form-group">
            <label htmlFor="itPower">IT Equipment Power (kW)</label>
            <input
              type="number"
              id="itPower"
              value={itPower}
              onChange={(e) => setItPower(e.target.value)}
              placeholder="e.g., 600"
              step="0.01"
              min="0"
              required
            />
          </div>

          {error && <div className="pue-error">{error}</div>}

          <div className="form-actions">
            <button
              type="button"
              className="reset-btn"
              onClick={handleReset}
            >
              Reset
            </button>
            <button
              type="submit"
              className="calculate-btn"
              disabled={loading}
            >
              {loading ? 'Calculating...' : 'Calculate PUE'}
            </button>
          </div>
        </form>

        {result && (
          <div className={`pue-result ${result.flagged ? 'flagged' : ''}`}>
            <div className="result-header">
              <h2>PUE Result</h2>
              {result.flagged && (
                <span className="flag-badge">
                  Above Threshold (1.6)
                </span>
              )}
            </div>

            <div className="result-value">
              <span className={`pue-number ${result.flagged ? 'flagged' : ''}`}>
                {result.pue}
              </span>
              <span className="pue-label">PUE</span>
            </div>

            <div className="result-breakdown">
              <div className="breakdown-item">
                <span className="breakdown-label">Total Facility Power</span>
                <span className="breakdown-value">{result.totalPower} kW</span>
              </div>
              <div className="breakdown-item">
                <span className="breakdown-label">IT Equipment Power</span>
                <span className="breakdown-value">{result.itPower} kW</span>
              </div>
              <div className="breakdown-item">
                <span className="breakdown-label">Cooling/Other Power</span>
                <span className="breakdown-value">{result.coolingPower} kW</span>
              </div>
            </div>

            <div className="result-info">
              <p>
                A PUE of {result.pue} means that for every 1 kW used by IT equipment, 
                {(parseFloat(result.pue) - 1).toFixed(2)} kW is used for cooling and other overhead.
              </p>
              {result.flagged && (
                <p className="warning-text">
                  Warning: PUE above 1.6 indicates significant inefficiency in power usage. 
                  Consider reviewing cooling systems and power distribution.
                </p>
              )}
            </div>
          </div>
        )}
      </div>
    </div>
  );
};

export default PueCalculator;
