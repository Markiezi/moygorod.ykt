export default function DiamondIcon({ className = '', decorative = false, label = 'Алмаз' }) {
  return (
    <svg
      className={`diamond-icon ${className}`.trim()}
      viewBox="0 0 24 24"
      role={decorative ? undefined : 'img'}
      aria-label={decorative ? undefined : label}
      aria-hidden={decorative || undefined}
      focusable="false"
    >
      <path d="M5.2 3.5h13.6l3.1 5.2L12 21 2.1 8.7l3.1-5.2Z" fill="#6fd1ed" stroke="#285b8f" strokeWidth="1.25" strokeLinejoin="round" />
      <path d="M5.2 3.5 8 8.7 12 21 2.1 8.7l3.1-5.2Zm13.6 0L16 8.7 12 21l9.9-12.3-3.1-5.2Z" fill="#d2f6ff" />
      <path d="M2.1 8.7H22M5.2 3.5 8 8.7l4-5.2 4 5.2 2.8-5.2M8 8.7h8" fill="none" stroke="#397eaa" strokeWidth=".8" strokeLinejoin="round" />
      <path d="M5.2 3.5h13.6l3.1 5.2L12 21 2.1 8.7l3.1-5.2Z" fill="none" stroke="#285b8f" strokeWidth="1.25" strokeLinejoin="round" />
    </svg>
  );
}
