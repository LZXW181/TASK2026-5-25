import { useState, useEffect } from 'react';
import { getZones } from '../../api/zones';
import { generateThermalReport } from '../../api/reports';

const MAX_DATE_RANGE = 90;

const ReportForm = ({ onGenerate }) => {
  const [zones, setZones] = useState([]);
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState(null);
  const [formData, setFormData] = useState({
    startDate: '',
    endDate: '',
    zoneId: '',
    reportType: 'thermal',
  });

  useEffect(() => {
    loadZones();
  }, []);

  const loadZones = async () => {
    try {
      const data = await getZones();
      setZones(data);
    } catch (err) {
      console.error('Failed to load zones:', err);
    }
  };

  const handleChange = (e) => {
    const { name, value } = e.target;
    setFormData((prev) => ({ ...prev, [name]: value }));
  };

  const validateDateRange = () => {
    if (!formData.startDate || !formData.endDate) {
      return 'Please select both start and end dates';
    }
    const start = new Date(formData.startDate);
    const end = new Date(formData.endDate);
    if (start > end) {
      return 'Start date must be before end date';
    }
    const diffDays = Math.ceil((end - start) / (1000 * 60 * 60 * 24));
    if (diffDays > MAX_DATE_RANGE) {
      return `Date range cannot exceed ${MAX_DATE_RANGE} days`;
    }
    return null;
  };

  const handleSubmit = async (e) => {
    e.preventDefault();
    const validationError = validateDateRange();
    if (validationError) {
      setError(validationError);
      return;
    }

    try {
      setLoading(true);
      setError(null);
      const report = await generateThermalReport(
        formData.startDate,
        formData.endDate,
        formData.zoneId || undefined
      );
      onGenerate?.(report);
    } catch (err) {
      console.error('Failed to generate report:', err);
      setError('Failed to generate report. Please try again.');
    } finally {
      setLoading(false);
    }
  };

  const reportTypes = [
    { value: 'thermal', label: 'Thermal Analysis' },
    { value: 'humidity', label: 'Humidity Analysis' },
    { value: 'airflow', label: 'Airflow Analysis' },
    { value: 'cei', label: 'CEI Trend' },
    { value: 'comprehensive', label: 'Comprehensive Report' },
  ];

  return (
    <div className="report-form-container">
      <h2>Generate Report</h2>

      {error && <div className="report-error-banner">{error}</div>}

      <form onSubmit={handleSubmit} className="report-form">
        <div className="form-row">
          <div className="form-group">
            <label htmlFor="startDate">Start Date</label>
            <input
              type="date"
              id="startDate"
              name="startDate"
              value={formData.startDate}
              onChange={handleChange}
              required
            />
          </div>

          <div className="form-group">
            <label htmlFor="endDate">End Date</label>
            <input
              type="date"
              id="endDate"
              name="endDate"
              value={formData.endDate}
              onChange={handleChange}
              max={formData.startDate ? 
                new Date(new Date(formData.startDate).getTime() + MAX_DATE_RANGE * 24 * 60 * 60 * 1000).toISOString().split('T')[0] 
                : undefined}
              required
            />
          </div>
        </div>

        <div className="form-row">
          <div className="form-group">
            <label htmlFor="zoneId">Zone (Optional)</label>
            <select
              id="zoneId"
              name="zoneId"
              value={formData.zoneId}
              onChange={handleChange}
            >
              <option value="">All Zones</option>
              {zones.map((zone) => (
                <option key={zone.id} value={zone.id}>
                  {zone.name}
                </option>
              ))}
            </select>
          </div>

          <div className="form-group">
            <label htmlFor="reportType">Report Type</label>
            <select
              id="reportType"
              name="reportType"
              value={formData.reportType}
              onChange={handleChange}
              required
            >
              {reportTypes.map((type) => (
                <option key={type.value} value={type.value}>
                  {type.label}
                </option>
              ))}
            </select>
          </div>
        </div>

        <button
          type="submit"
          className="generate-btn"
          disabled={loading}
        >
          {loading ? 'Generating...' : 'Generate Report'}
        </button>
      </form>
    </div>
  );
};

export default ReportForm;
