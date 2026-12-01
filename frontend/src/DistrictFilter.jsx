import { useDistricts } from './districts';
import { useLang } from './lang';

export default function DistrictFilter() {
  const { districts, districtsError, selectedDistrictId, selectDistrict } = useDistricts();
  const { t, text } = useLang();

  return (
    <label className="district-filter">
      <span>{t.filterDistrict}</span>
      <select value={selectedDistrictId} onChange={(event) => selectDistrict(event.target.value)}>
        <option value="">{t.allDistricts}</option>
        {districts.map((district) => (
          <option key={district.id} value={district.id}>{text(district.name)}</option>
        ))}
      </select>
      {districtsError && <span className="form-error" role="alert">{t.loadError}</span>}
    </label>
  );
}
