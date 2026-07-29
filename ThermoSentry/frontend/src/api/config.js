import client from './client';

export const getConfigParameters = async () => {
  const { data } = await client.get('/config');
  return data;
};

export const updateConfigParameter = async (key, value, type, description) => {
  const payload = { value };
  if (type) payload.type = type;
  if (description) payload.description = description;
  const { data } = await client.put(`/config/${key}`, payload);
  return data;
};
