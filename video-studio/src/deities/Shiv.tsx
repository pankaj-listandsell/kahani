import React from 'react';
import {BlessPalm, Band, Eyes, LINE, Limb, Smile, useIdle} from './parts';

const SKIN = '#7FA6DD';
const SKIN_D = '#5A84C2';
const HAIR = '#2A1B3D';
const TIGER = '#F59E0B';
const SNAKE = '#16A34A';
const RUDRAKSH = '#7C2D12';
const SILVER = '#CBD5E1';

/** 🔱 Shiv ji — jata me chaand + behti Ganga, teesri aankh, saanp, rudraksh, trishul + damru, baagh-chhaal */
export const Shiv: React.FC = () => {
  const {f, blink, breathe, headTilt, sway, glow} = useIdle(2);
  const damru = Math.sin(f / 2.5) * 10;
  const tongue = (f % 40) < 8;
  const flow = -(f * 4) % 60;

  return (
    <svg viewBox="0 0 600 900" width="100%" height="100%" style={{overflow: 'visible'}}>
      {/* ---------- Trishul + damru (peeche) ---------- */}
      <line x1={150} y1={120} x2={164} y2={860} stroke={LINE} strokeWidth={20} strokeLinecap="round" />
      <line x1={150} y1={120} x2={164} y2={860} stroke={SILVER} strokeWidth={12} strokeLinecap="round" />
      <path d="M150 130 L 150 40 M 112 70 Q 112 130 150 132 Q 188 130 188 70" stroke={LINE} strokeWidth={18} fill="none" strokeLinecap="round" />
      <path d="M150 130 L 150 40 M 112 70 Q 112 130 150 132 Q 188 130 188 70" stroke={SILVER} strokeWidth={10} fill="none" strokeLinecap="round" />
      <path d="M150 22 L 160 48 L 140 48 Z M112 52 L 122 76 L 102 76 Z M188 52 L 198 76 L 178 76 Z" fill={SILVER} stroke={LINE} strokeWidth={4} strokeLinejoin="round" />
      <g transform={`rotate(${damru} 152 190)`}>
        <path d="M128 168 L 176 168 L 152 190 Z M128 212 L 176 212 L 152 190 Z" fill="#B45309" stroke={LINE} strokeWidth={4} strokeLinejoin="round" />
        <rect x={124} y={162} width={56} height={9} rx={3} fill="#FDE68A" stroke={LINE} strokeWidth={3} />
        <rect x={124} y={209} width={56} height={9} rx={3} fill="#FDE68A" stroke={LINE} strokeWidth={3} />
        <path d="M152 190 Q 196 196 190 230" stroke={RED_RIBBON} strokeWidth={5} fill="none" />
        <circle cx={190} cy={232} r={6} fill={LINE} />
      </g>

      {/* ---------- Kandhe par bikhri jata ---------- */}
      <path d="M220 250 Q 180 360 196 470 L 236 470 Q 226 380 250 300 Z" fill={HAIR} stroke={LINE} strokeWidth={4} />
      <path d="M380 250 Q 420 360 404 470 L 364 470 Q 374 380 350 300 Z" fill={HAIR} stroke={LINE} strokeWidth={4} />

      {/* ---------- Pair ---------- */}
      <Limb d="M258 640 L 240 840" w={54} color={SKIN} />
      <Limb d="M342 640 L 360 840" w={54} color={SKIN} />
      <ellipse cx={228} cy={862} rx={48} ry={19} fill={SKIN} stroke={LINE} strokeWidth={5} />
      <ellipse cx={372} cy={862} rx={48} ry={19} fill={SKIN} stroke={LINE} strokeWidth={5} />
      <rect x={212} y={814} width={52} height={12} rx={5} fill={RUDRAKSH} stroke={LINE} strokeWidth={3} />
      <rect x={336} y={814} width={52} height={12} rx={5} fill={RUDRAKSH} stroke={LINE} strokeWidth={3} />

      {/* ---------- Baagh-chhaal ---------- */}
      <path d="M196 560 L404 560 L 432 712 L 370 690 L 340 730 L 300 696 L 260 730 L 230 690 L 168 712 Z" fill={TIGER} stroke={LINE} strokeWidth={5} strokeLinejoin="round" />
      {[
        'M220 590 q 14 18 0 34', 'M262 600 q 12 22 -2 40', 'M318 596 q 14 20 0 40', 'M368 592 q 12 18 -2 36',
        'M200 650 q 18 8 26 30', 'M392 650 q -18 8 -26 30', 'M290 650 q 10 14 0 30',
      ].map((d) => (
        <path key={d} d={d} stroke="#1F0A04" strokeWidth={8} fill="none" strokeLinecap="round" />
      ))}

      {/* ---------- Dhad ---------- */}
      <g transform={`translate(300 560) scale(1 ${breathe}) translate(-300 -560)`}>
        <path d="M212 362 Q300 324 388 362 Q 412 462 398 562 L202 562 Q188 462 212 362Z" fill={SKIN} stroke={LINE} strokeWidth={5} />
        <path d="M250 428 Q300 452 350 428" stroke={SKIN_D} strokeWidth={5} fill="none" strokeLinecap="round" />
        <path d="M300 456 L300 532" stroke={SKIN_D} strokeWidth={4} fill="none" strokeLinecap="round" />
        {/* Rudraksh mala */}
        {Array.from({length: 15}).map((_, i) => {
          const t = i / 14;
          const x = 232 + 136 * t;
          const y = 372 + 150 * 4 * t * (1 - t) * 0.62;
          return <circle key={i} cx={x} cy={y} r={8} fill={RUDRAKSH} stroke={LINE} strokeWidth={2.5} />;
        })}
        <rect x={194} y={546} width={212} height={26} rx={8} fill={RUDRAKSH} stroke={LINE} strokeWidth={4} />
      </g>

      {/* ---------- Trishul wala haath ---------- */}
      <Limb d="M226 388 Q 178 440 160 492" w={48} color={SKIN} />
      <Band x={196} y={432} a={-55} color={RUDRAKSH} />
      <circle cx={160} cy={494} r={27} fill={SKIN} stroke={LINE} strokeWidth={5} />

      {/* ---------- Ashirwad ---------- */}
      <Limb d="M374 390 L 446 470" w={46} color={SKIN} />
      <Band x={412} y={430} a={48} color={RUDRAKSH} />
      <g transform={`rotate(${sway * 3} 446 470)`}>
        <Limb d="M446 470 L 460 400" w={42} color={SKIN} />
        <BlessPalm x={462} y={358} skin={SKIN} inner="#BFD5F2" glow={glow} />
      </g>

      {/* ---------- Gale ka saanp ---------- */}
      <path d="M232 362 Q 300 410 368 362 Q 392 340 382 300" stroke={LINE} strokeWidth={24} fill="none" strokeLinecap="round" />
      <path d="M232 362 Q 300 410 368 362 Q 392 340 382 300" stroke={SNAKE} strokeWidth={16} fill="none" strokeLinecap="round" />
      <path d="M244 370 Q 300 402 360 368" stroke="#86EFAC" strokeWidth={4} fill="none" strokeDasharray="2 12" strokeLinecap="round" />
      <g transform={`translate(384 290) rotate(${sway * 6})`}>
        <ellipse cx={0} cy={0} rx={22} ry={16} fill={SNAKE} stroke={LINE} strokeWidth={4} />
        <circle cx={8} cy={-5} r={3} fill="#FEF08A" />
        {tongue && <path d="M20 2 L 36 0 L 42 -6 M36 0 L 42 6" stroke={RED_RIBBON} strokeWidth={3} fill="none" />}
      </g>

      {/* ---------- Sir ---------- */}
      <g transform={`rotate(${headTilt} 300 345)`}>
        <rect x={272} y={322} width={56} height={38} fill={SKIN} stroke={LINE} strokeWidth={5} />
        <circle cx={300} cy={255} r={84} fill={SKIN} stroke={LINE} strokeWidth={5} />
        {/* Baal (maathe par) */}
        <path d="M216 250 Q 220 168 300 162 Q 380 168 384 250 Q 360 200 300 196 Q 240 200 216 250Z" fill={HAIR} stroke={LINE} strokeWidth={4} />
        {/* Kundal */}
        <circle cx={214} cy={290} r={12} fill="none" stroke={SILVER} strokeWidth={6} />
        <circle cx={386} cy={290} r={12} fill="none" stroke={SILVER} strokeWidth={6} />
        <Eyes y={262} dx={32} rx={16} ry={14} blink={blink} skin={SKIN} calm />
        <path d="M250 236 Q 268 228 286 234 M314 234 Q 332 228 350 236" stroke={LINE} strokeWidth={5} fill="none" strokeLinecap="round" />
        <path d="M300 268 L 296 292 Q 300 296 306 292" stroke={SKIN_D} strokeWidth={4} fill="none" strokeLinecap="round" />
        <Smile y={310} w={20} />
        {/* Tripund + teesri aankh */}
        {[206, 216, 226].map((y) => (
          <line key={y} x1={262} y1={y} x2={338} y2={y} stroke="#F8FAFC" strokeWidth={5} strokeLinecap="round" />
        ))}
        <ellipse cx={300} cy={216} rx={7} ry={13} fill={RED_RIBBON} stroke={LINE} strokeWidth={3} />

        {/* Jata ka joodha */}
        <ellipse cx={300} cy={150} rx={58} ry={34} fill={HAIR} stroke={LINE} strokeWidth={4} />
        <ellipse cx={300} cy={118} rx={44} ry={30} fill={HAIR} stroke={LINE} strokeWidth={4} />
        <ellipse cx={300} cy={90} rx={30} ry={22} fill={HAIR} stroke={LINE} strokeWidth={4} />
        <path d="M262 150 Q 300 136 338 150 M270 118 Q 300 106 330 118" stroke="#4C3A66" strokeWidth={4} fill="none" />
        {Array.from({length: 7}).map((_, i) => (
          <circle key={i} cx={262 + i * 13} cy={170} r={4} fill={RUDRAKSH} />
        ))}
        {/* Chaand */}
        <path d="M348 86 A 30 30 0 1 0 352 140 A 22 22 0 1 1 348 86 Z" fill="#F8FAFC" stroke={LINE} strokeWidth={3} />
        {/* Ganga — jata se behti dhaara */}
        <path d="M300 70 Q 270 20 232 34 Q 210 44 214 70" stroke="#7DD3FC" strokeWidth={10} fill="none" strokeLinecap="round" />
        <path d="M300 70 Q 270 20 232 34 Q 210 44 214 70" stroke="#E0F2FE" strokeWidth={4} fill="none" strokeLinecap="round" strokeDasharray="10 14" strokeDashoffset={flow} />
        <circle cx={214} cy={84} r={5} fill="#7DD3FC" opacity={0.8} />
        <circle cx={220} cy={100} r={3.5} fill="#7DD3FC" opacity={0.6} />
      </g>
    </svg>
  );
};

const RED_RIBBON = '#DC2626';
