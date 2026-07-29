import { useRef } from 'react';
import { downloadReport } from '../../api/reports';

const ReportPreview = ({ report, onClose }) => {
  const iframeRef = useRef(null);

  const handleDownload = async () => {
    if (!report?.id) return;
    try {
      const blob = await downloadReport(report.id);
      const url = window.URL.createObjectURL(blob);
      const a = document.createElement('a');
      a.href = url;
      a.download = `report-${report.id}.html`;
      document.body.appendChild(a);
      a.click();
      document.body.removeChild(a);
      window.URL.revokeObjectURL(url);
    } catch (err) {
      console.error('Failed to download report:', err);
    }
  };

  const handlePrint = () => {
    const iframe = iframeRef.current;
    if (iframe?.contentWindow) {
      iframe.contentWindow.print();
    }
  };

  if (!report) {
    return (
      <div className="report-preview-empty">
        <p>No report to preview</p>
        <button onClick={onClose}>Close</button>
      </div>
    );
  }

  return (
    <div className="report-preview-container">
      <div className="preview-header">
        <h2>Report Preview</h2>
        <div className="preview-actions">
          <button
            className="download-btn"
            onClick={handleDownload}
          >
            Download
          </button>
          <button
            className="print-btn"
            onClick={handlePrint}
          >
            Print
          </button>
          <button
            className="close-btn"
            onClick={onClose}
          >
            Close
          </button>
        </div>
      </div>

      <div className="preview-content">
        <iframe
          ref={iframeRef}
          srcDoc={report.html_content || report.content}
          title="Report Preview"
          className="report-iframe"
        />
      </div>

      {report.metadata && (
        <div className="preview-metadata">
          <span>Generated: {new Date(report.generated_at).toLocaleString()}</span>
          <span>Period: {report.metadata.startDate} to {report.metadata.endDate}</span>
        </div>
      )}
    </div>
  );
};

export default ReportPreview;
