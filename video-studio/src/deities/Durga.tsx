import React from 'react';
import {BlessPalm, Band, Crown, Eyes, GOLD, GOLD_D, LINE, Limb, Necklace, RED, useIdle} from './parts';

const SKIN = '#F6C29A';
const SKIN_D = '#E0A070';
const SAREE = '#C8102E';
const SAREE_D = '#9B0B22';
const HAIR = '#1A1020';
const SILVER = '#CBD5E1';

/** 🌺 Mata Rani (Durga Maa) — laal chunri + saree, mukut, chaar haath (trishul · ghoomta chakra · kamal · ashirwad) */
export const Durga: React.FC = () => {
  const {f, blink, breathe, headTilt, sway, glow} = useIdle(4);
  const chakra = f * 4;

  return (
    <svg viewBox="0 0 600 900" width="100%" height="100%" style={{overflow: 'visible'}}>
      {/* ---------- Chunri (peeche ka hissa) ---------- */}
      <path d="M300 112 Q 196 120 182 260 Q 160 380 150 470 L 450 470 Q 440 380 418 260 Q 404 120 300 112Z" fill={SAREE_D} stroke={LINE} strokeWidth={5} />
      {Array.from({length: 18}).map((_, i) => (
        <circle key={i} cx={176 + (i % 6) * 50} cy={300 + Math.floor(i / 6) * 60} r={4} fill={GOLD} opacity={0.9} />
      ))}

      {/* ---------- Upar wale haath ---------- */}
      <line x1={136} y1={100} x2={150} y2={640} stroke={LINE} strokeWidth={18} strokeLinecap="round" />
      <line x1={136} y1={100} x2={150} y2={640} stroke={SILVER} strokeWidth={10} strokeLinecap="round" />
      <path d="M136 108 L 136 30 M 100 58 Q 100 112 136 114 Q 172 112 172 58" stroke={LINE} strokeWidth={16} fill="none" strokeLinecap="round" />
      <path d="M136 108 L 136 30 M 100 58 Q 100 112 136 114 Q 172 112 172 58" stroke={SILVER} strokeWidth={9} fill="none" strokeLinecap="round" />
      <path d="M136 14 L 145 38 L 127 38 Z M100 42 L 109 64 L 91 64 Z M172 42 L 181 64 L 163 64 Z" fill={SILVER} stroke={LINE} strokeWidth={4} strokeLinejoin="round" />
      <Limb d="M224 396 Q 168 360 142 300" w={38} color={SKIN} />
      <Band x={160} y={326} a={-60} w={34} />
      <circle cx={141} cy={298} r={22} fill={SKIN} stroke={LINE} strokeWidth={5} />

      <Limb d="M376 396 Q 432 360 458 300" w={38} color={SKIN} />
      <Band x={440} y={326} a={60} w={34} />
      <g transform={`translate(468 236) rotate(${chakra})`}>
        <circle r={46} fill="none" stroke="#FCD34D" strokeWidth={4} opacity={glow} />
        {Array.from({length: 12}).map((_, i) => (
          <path key={i} d="M-6 -40 L 0 -56 L 6 -40 Z" fill={GOLD} stroke={LINE} strokeWidth={2} transform={`rotate(${i * 30})`} />
        ))}
        <circle r={38} fill={GOLD} stroke={LINE} strokeWidth={4} />
        <circle r={26} fill="none" stroke={GOLD_D} strokeWidth={4} />
        {Array.from({length: 6}).map((_, i) => (
          <line key={i} x1={0} y1={-26} x2={0} y2={26} stroke={GOLD_D} strokeWidth={3} transform={`rotate(${i * 30})`} />
        ))}
        <circle r={7} fill={RED} stroke={LINE} strokeWidth={2} />
      </g>
      <circle cx={458} cy={298} r={22} fill={SKIN} stroke={LINE} strokeWidth={5} />

      {/* ---------- Saree (ghaghra) + pair ---------- */}
      <ellipse cx={252} cy={862} rx={40} ry={16} fill={SKIN} stroke={LINE} strokeWidth={4} />
      <ellipse cx={348} cy={862} rx={40} ry={16} fill={SKIN} stroke={LINE} strokeWidth={4} />
      <path d="M228 858 L 276 858 M324 858 L 372 858" stroke="#DC2626" strokeWidth={5} />
      <path d="M206 556 L394 556 L 446 850 Q 300 872 154 850 Z" fill={SAREE} stroke={LINE} strokeWidth={5} strokeLinejoin="round" />
      <path d="M160 836 Q 300 858 440 836" stroke={GOLD} strokeWidth={14} fill="none" />
      <path d="M160 836 Q 300 858 440 836" stroke={GOLD_D} strokeWidth={3} fill="none" strokeDasharray="3 9" />
      {[250, 280, 310, 340].map((x) => (
        <path key={x} d={`M${x} 580 L ${x + (x - 300) * 0.35} 830`} stroke={SAREE_D} strokeWidth={5} fill="none" />
      ))}

      {/* ---------- Dhad (choli + pallu) ---------- */}
      <g transform={`translate(300 556) scale(1 ${breathe}) translate(-300 -556)`}>
        <path d="M216 364 Q300 330 384 364 Q 400 460 392 562 L208 562 Q200 460 216 364Z" fill={SAREE} stroke={LINE} strokeWidth={5} />
        <path d="M368 368 L 330 360 L 214 546 L 244 562 Z" fill={SAREE_D} stroke={LINE} strokeWidth={4} strokeLinejoin="round" />
        <path d="M330 360 L 214 546" stroke={GOLD} strokeWidth={8} />
        <rect x={204} y={540} width={192} height={24} rx={8} fill={GOLD} stroke={LINE} strokeWidth={4} />
        <Necklace y={368} w={56} />
      </g>

      {/* ---------- Neeche wale haath ---------- */}
      <Limb d="M222 420 Q 180 480 182 530" w={40} color={SKIN} />
      {[500, 514].map((y) => (
        <Band key={y} x={182} y={y} a={-86} w={34} color={y === 500 ? GOLD : '#DC2626'} />
      ))}
      <g transform={`translate(182 498) rotate(${sway * 4})`}>
        {[-60, -30, 0, 30, 60].map((a) => (
          <ellipse key={a} cx={0} cy={-26} rx={14} ry={30} fill="#F9A8D4" stroke={LINE} strokeWidth={3} transform={`rotate(${a})`} />
        ))}
        <circle r={12} fill={GOLD} stroke={LINE} strokeWidth={3} />
      </g>
      <circle cx={182} cy={538} r={22} fill={SKIN} stroke={LINE} strokeWidth={5} />

      <Limb d="M378 420 L 444 488" w={40} color={SKIN} />
      <g transform={`rotate(${sway * 3} 444 488)`}>
        <Limb d="M444 488 L 458 420" w={36} color={SKIN} />
        <Band x={452} y={452} a={-80} w={34} />
        <Band x={454} y={438} a={-80} w={34} color="#DC2626" />
        <BlessPalm x={460} y={380} skin={SKIN} inner="#F7A8A8" glow={glow} />
      </g>

      {/* ---------- Sir ---------- */}
      <g transform={`rotate(${headTilt} 300 345)`}>
        <rect x={276} y={322} width={48} height={38} fill={SKIN} stroke={LINE} strokeWidth={5} />
        <path d="M214 262 Q 210 170 300 164 Q 390 170 386 262 L 392 340 L 208 340 Z" fill={HAIR} stroke={LINE} strokeWidth={4} />
        <ellipse cx={300} cy={256} rx={78} ry={84} fill={SKIN} stroke={LINE} strokeWidth={5} />
        <path d="M222 244 Q 230 186 300 182 Q 370 186 378 244 Q 346 206 300 204 Q 254 206 222 244Z" fill={HAIR} />
        <line x1={300} y1={184} x2={300} y2={204} stroke="#DC2626" strokeWidth={5} strokeLinecap="round" />
        {/* Jhumke */}
        {[222, 378].map((x) => (
          <g key={x}>
            <circle cx={x} cy={286} r={7} fill={GOLD} stroke={LINE} strokeWidth={2} />
            <path d={`M${x - 12} 312 Q ${x} 290 ${x + 12} 312 Z`} fill={GOLD} stroke={LINE} strokeWidth={3} />
          </g>
        ))}
        <Eyes y={260} dx={30} rx={17} ry={14} blink={blink} skin={SKIN} kajal />
        <path d="M250 236 Q 268 226 286 234 M314 234 Q 332 226 350 236" stroke={LINE} strokeWidth={5} fill="none" strokeLinecap="round" />
        <circle cx={300} cy={222} r={9} fill="#DC2626" stroke={LINE} strokeWidth={2} />
        <path d="M300 270 L 296 292 Q 300 296 306 292" stroke={SKIN_D} strokeWidth={4} fill="none" strokeLinecap="round" />
        <circle cx={316} cy={292} r={10} fill="none" stroke={GOLD} strokeWidth={4} />
        <path d="M280 312 Q 300 326 320 312 Q 300 318 280 312Z" fill="#DC2626" stroke="#9B1C1C" strokeWidth={3} />
        <ellipse cx={256} cy={292} rx={13} ry={8} fill="#F87171" opacity={0.35} />
        <ellipse cx={344} cy={292} rx={13} ry={8} fill="#F87171" opacity={0.35} />
        <Crown y={188} w={150} h={112} />
        {/* Chunri ka aage wala kinaara */}
        <path d="M206 300 Q 196 168 300 150 Q 404 168 394 300" stroke={SAREE} strokeWidth={22} fill="none" strokeLinecap="round" />
        <path d="M206 300 Q 196 168 300 150 Q 404 168 394 300" stroke={GOLD} strokeWidth={6} fill="none" strokeDasharray="2 10" strokeLinecap="round" />
      </g>
    </svg>
  );
};
