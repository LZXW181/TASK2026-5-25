import client from './client';

export const generateThermalReport = async (startDate, endDate) => {
  const { data } = await client.get('/reports/thermal', {
    params: { start_date: startDate, end_date: endDate },
  });
  return data;
};

export const downloadReport = async (reportId) => {
  const { data } = await client.get(`/reports/export/${reportId}`, {
    responseType: 'blob',
  });
  return data;
};
