import { createContext, useContext, useState, useEffect, useCallback } from 'react';
import { login as apiLogin, logout as apiLogout, getCurrentUser, isAuthenticated } from '../api/auth';

const AuthContext = createContext(null);

export function AuthProvider({ children }) {
  const [user, setUser] = useState(() => getCurrentUser());
  const [token, setToken] = useState(() => localStorage.getItem('token'));
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    const initializeAuth = () => {
      const storedUser = getCurrentUser();
      const storedToken = localStorage.getItem('token');
      if (storedToken && storedUser) {
        setUser(storedUser);
        setToken(storedToken);
      } else {
        setUser(null);
        setToken(null);
      }
      setLoading(false);
    };
    initializeAuth();
  }, []);

  const login = useCallback(async (username, password) => {
    try {
      const data = await apiLogin(username, password);
      setUser(data.user);
      setToken(data.token);
      return data;
    } catch (error) {
      setUser(null);
      setToken(null);
      throw error;
    }
  }, []);

  const logout = useCallback(async () => {
    try {
      await apiLogout();
    } finally {
      setUser(null);
      setToken(null);
    }
  }, []);

  const checkAuth = useCallback(() => {
    const currentToken = localStorage.getItem('token');
    const currentUser = getCurrentUser();
    if (!currentToken || !currentUser) {
      setUser(null);
      setToken(null);
      return false;
    }
    return true;
  }, []);

  const refreshToken = useCallback(async () => {
    const currentToken = localStorage.getItem('token');
    if (!currentToken) {
      setUser(null);
      setToken(null);
      return false;
    }
    try {
      setUser(getCurrentUser());
      setToken(currentToken);
      return true;
    } catch {
      setUser(null);
      setToken(null);
      return false;
    }
  }, []);

  const getRole = useCallback(() => {
    return user?.role || null;
  }, [user]);

  const value = {
    user,
    token,
    loading,
    isAuthenticated: !!token && !!user,
    login,
    logout,
    checkAuth,
    refreshToken,
    getRole,
  };

  return (
    <AuthContext.Provider value={value}>
      {children}
    </AuthContext.Provider>
  );
}

export function useAuth() {
  const context = useContext(AuthContext);
  if (!context) {
    throw new Error('useAuth must be used within an AuthProvider');
  }
  return context;
}

export default AuthContext;
