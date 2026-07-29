import client from './client';

export const getUsers = async () => {
  const { data } = await client.get('/users');
  return data;
};

export const createUser = async (userData) => {
  const { data } = await client.post('/users', userData);
  return data;
};

export const updateUser = async (id, userData) => {
  const { data } = await client.put(`/users/${id}`, userData);
  return data;
};

export const deleteUser = async (id) => {
  const { data } = await client.delete(`/users/${id}`);
  return data;
};
