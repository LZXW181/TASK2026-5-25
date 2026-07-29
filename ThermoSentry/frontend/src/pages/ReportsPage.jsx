import { useState, useEffect } from 'react';
import ReportForm from '../components/Reports/ReportForm';
import ReportPreview from '../components/Reports/ReportPreview';
import LoadingSpinner from '../components/common/LoadingSpinner';
import { getReports } from '../api/reports';
import './ReportsPage.css';

const ReportsPage = () => {
  const [reports, setReports] = useState([]);
  const [loading, setLoading] = useState(true);
  const [selectedReport, setSelectedReport] = useState(null);
  const [activeTab, setActiveTab] = useState('generate');

  useEffect(() => {
    loadReports();
  }, []);

  const loadReports = async () => {
    try {
      setLoading(true);
      const data = await getReports();
      setReports(data || []);
    } catch (error) {
      console.error('Failed to load reports:', error);
    } finally {
      setLoading(false);
    }
  };

  const handleReportGenerated = (report) => {
    setSelectedReport(report);
    setActiveTab('preview');
    loadReports();
  };

  const handleSelectReport = (report) => {
    setSelectedReport(report);
    setActiveTab('preview');
  };

  return (
    <div className="reports-page">
      <div className="page-header">
        <h1>Reports</h1>
      </div>

      <div className="reports-tabs">
        <button
          className={`tab-btn ${activeTab === 'generate' ? 'active' : ''}`}
          onClick={() => setActiveTab('generate')}
        >
          Generate Report
        </button>
        <button
          className={`tab-btn ${activeTab === 'history' ? 'active' : ''}`}
          onClick={() => setActiveTab('history')}
        >
          Report History
        </button>
        {selectedReport && (
          <button
            className={`tab-btn ${activeTab === 'preview' ? 'active' : ''}`}
            onClick={() => setActiveTab('preview')}
          >
            Preview
          </button>
        )}
      </div>

      <div className="reports-content">
        {activeTab === 'generate' && (
          <ReportForm onGenerate={handleReportGenerated} />
        )}

        {activeTab === 'history' && (
          <div className="report-history">
            <h2>Previous Reports</h2>
            {loading ? (
              <LoadingSpinner message="Loading reports..." />
            ) : reports.length === 0 ? (
              <div className="empty-state">
                <p>No reports generated yet.</p>
                <p>Create your first report using the Generate Report tab.</p>
              </div>
            ) : (
              <div className="reports-list">
                {reports.map((report) => (
                  <div
                    key={report.id}
                    className="report-item"
                    onClick={() => handleSelectReport(report)}
                  >
                    <div className="report-info">
                      <span className="report-type">{report.type}</span>
                      <span className="report-date">
                        {new Date(report.created_at).toLocaleDateString()}
                      </span>
                    </div>
                    <div className="report-meta">
                      <span className="report-range">
                        {report.start_date} - {report.end_date}
                      </span>
                      {report.zone && (
                        <span className="report-zone">{report.zone.name}</span>
                      )}
                    </div>
                  </div>
                ))}
              </div>
            )}
          </div>
        )}

        {activeTab === 'preview' && selectedReport && (
          <ReportPreview report={selectedReport} />
        )}
      </div>
    </div>
  );
};

export default ReportsPage;