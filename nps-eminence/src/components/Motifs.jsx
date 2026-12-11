const BASE = import.meta.env.BASE_URL

// Deux motifs symétriques qui se rapprochent du centre quand la note augmente (V30).
export default function Motifs({ score, label }) {
  const p = score === null ? 0.42 : score / 10
  const d = 270 - 145 * p
  return (
    <div className="stage-wrap">
      <svg className="stage" viewBox="0 0 900 480" role="img" aria-label={label} xmlns="http://www.w3.org/2000/svg">
        <defs>
          <image id="brandMotif" href={BASE + 'assets/motif.png'} x="-135" y="-135" width="270" height="270" />
        </defs>
        <g className="motif" style={{ transform: `translate(${450 + d}px,140px)` }}>
          <use href="#brandMotif" />
        </g>
        <g className="motif" style={{ transform: `translate(${450 - d}px,340px)` }}>
          <use href="#brandMotif" />
        </g>
      </svg>
    </div>
  )
}
