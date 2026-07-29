import client from './client';

export const getConfig = async () => {
  const { data } = await client.get('/admin/config');
  return data;
};

export const updateConfig = async (configData) => {
  const { data } = await client.put('/admin/config', configData);
  return data;
};

export const getObservability = async () => {
  const { data } = await client.get('/admin/observability');
  return data;
};

export const getBackups = async () => {
  const { data } = await client.get('/admin/backups');
  return data;
};

export const createBackup = async () => {
  const { data } = await client.post('/admin/backups');
  return data;
};

export const restoreBackup = async (backupId) => {
  const { data } = await client.post(`/admin/backups/${backupId}/restore`);
  return data;
};

export const getWebhooks = async () => {
  const { data } = await client.get('/admin/webhooks');
  return data;
};

export const createWebhook = async (webhookData) => {
  const { data } = await client.post('/admin/webhooks', webhookData);
  return data;
};

export const updateWebhook = async (id, webhookData) => {
  const { data } = await client.put(`/admin/webhooks/${id}`, webhookData);
  return data;
};

export const deleteWebhook = async (id) => {
  const { data } = await client.delete(`/admin/webhooks/${id}`);
  return data;
};

export const testWebhook = async (id) => {
  const { data } = await client.post(`/admin/webhooks/${id}/test`);
  return data;
};
