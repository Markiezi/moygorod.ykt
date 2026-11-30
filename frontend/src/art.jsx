const files = {
  lighting: { src: '/images/lighting.png', tone: 'green' },
  roads: { src: '/images/roads.png', tone: 'blue' },
  people: { src: '/images/people.png', tone: 'sand' },
};

export function Artwork({ name, width, height }) {
  const file = files[name] || files.lighting;
  return (
    <div className={`art art-${file.tone}`}>
      <img src={file.src} alt="" width={width} height={height} />
    </div>
  );
}
