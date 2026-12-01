import { createContext, useContext, useEffect, useMemo, useState } from 'react';
import { api } from './api';
import { useAuth } from './auth';

const DistrictContext = createContext(null);
const FILTER_KEY = 'moygorod_district_filter';

export function DistrictProvider({ children }) {
  const { user } = useAuth();
  const [districts, setDistricts] = useState([]);
  const [districtsError, setDistrictsError] = useState(false);
  const [selectedDistrictId, setSelectedDistrictId] = useState(() => localStorage.getItem(FILTER_KEY) || '');

  useEffect(() => {
    api('/districts')
      .then((data) => setDistricts(data.data || []))
      .catch(() => setDistrictsError(true));
  }, []);

  useEffect(() => {
    if (!selectedDistrictId && user?.district?.id) {
      setSelectedDistrictId(String(user.district.id));
    }
  }, [selectedDistrictId, user?.district?.id]);

  const value = useMemo(() => ({
    districts,
    districtsError,
    selectedDistrictId,
    selectDistrict(id) {
      const value = id ? String(id) : '';
      setSelectedDistrictId(value);
      if (value) localStorage.setItem(FILTER_KEY, value);
      else localStorage.removeItem(FILTER_KEY);
    },
  }), [districts, selectedDistrictId]);

  return <DistrictContext.Provider value={value}>{children}</DistrictContext.Provider>;
}

export function useDistricts() {
  return useContext(DistrictContext);
}
