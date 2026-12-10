import React from 'react';
import {interpolate} from 'remotion';
import {Band, Crown, Eyes, GOLD, LINE, Limb, Necklace, RED, useIdle} from './parts';

const SKIN = '#3F7FCC';
const SKIN_D = '#2C62A6';
const HAIR = '#1E1B2E';
const PITAMBAR = '#FACC15';
const PITAMBAR_D = '#D9A50B';
const DUPATTA = '#F97316';
const FLUTE = '#92400E';

/** Note ki shakl (♪) — x, y par */
const Note: React.FC<{x: number; y: number; o: number; s: number}> = ({x, y, o, s}) => (
  <g transform={`translate(${x} ${y}) scale(${s})`} opacity={o}>
    <ellipse cx={0} cy={0} rx={11} ry={8} fill="#FFF7D6" transform="rotate(-20)" />
    <path d="M9 -2 L 9 -40 Q 22 -34 26 -22" stroke="#FFF7D6" strokeWidth={4} fill="none" strokeLinecap="round" />
  </g>
);

/** 🪈 Krishna ji — mor-pankh (hilta), bansuri (sur udte), vaijanti mala, peetambar, tribhang pair */
export const Krishna: React.FC = () => {
  const {f, blink, breathe, headTilt, sway} = useIdle(3);
  const feather = Math.sin(f / 14) * 6;

  // Vaijanti mala ke phool
  const mala = Array.from({length: 22}).map((_, i) => {
    const t = i / 21;
    const x = 236 + 128 * t + Math.sin(t * Math.PI) * 0;
    const y = 378 + Math.sin(t * Math.PI) * 360;
    return {x, y, c: ['#DC2626', '#FFFDF7', '#FACC15', '#16A34A'][i % 4]};
  });

  return (
    <svg viewBox="0 0 600 900" width="100%" height="100%" style={{overflow: 'visible'}}>
      {/* ---------- Pair (ek ke aage ek — tribhang) ---------- */}
      <Limb d="M330 650 L 268 842" w={52} color={SKIN} />
      <Limb d="M268 650 L 330 842" w={52} color={SKIN} />
      <ellipse cx={252} cy={862} rx={46} ry={18} fill={SKIN} stroke={LINE} strokeWidth={5} />
      <ellipse cx={346} cy={862} rx={46} ry={18} fill={SKIN} stroke={LINE} strokeWidth={5} />
      <rect x={236} y={818} width={50} height={12} rx={5} fill={GOLD} stroke={LINE} strokeWidth={3} />
      <rect x={310} y={818} width={50} height={12} rx={5} fill={GOLD} stroke={LINE} strokeWidth={3} />

      {/* ---------- Peetambar ---------- */}
      <path d="M196 560 L404 560 L 424 720 Q 380 748 330 730 L 300 704 L 270 730 Q 220 748 176 720 Z" fill={PITAMBAR} stroke={LINE} strokeWidth={5} strokeLinejoin="round" />
      <path d="M184 720 Q 220 748 270 730 L 300 704 L 330 730 Q 380 748 416 720" stroke={RED} strokeWidth={8} fill="none" />
      <path d="M238 590 L 226 708 M362 590 L 374 708" stroke={PITAMBAR_D} strokeWidth={5} fill="none" />

      {/* ---------- Dhad ---------- */}
      <g transform={`translate(300 560) scale(1 ${breathe}) translate(-300 -560)`}>
        <path d="M214 364 Q300 328 386 364 Q 408 462 396 562 L204 562 Q190 462 214 364Z" fill={SKIN} stroke={LINE} strokeWidth={5} />
        <path d="M252 428 Q300 450 348 428" stroke={SKIN_D} strokeWidth={5} fill="none" strokeLinecap="round" />
        {/* Dupatta */}
        <path d="M376 366 L 334 360 L 204 548 L 232 566 Z" fill={DUPATTA} stroke={LINE} strokeWidth={4} strokeLinejoin="round" />
        <path d="M334 360 L 204 548" stroke={GOLD} strokeWidth={5} />
        <rect x={196} y={546} width={208} height={28} rx={8} fill={GOLD} stroke={LINE} strokeWidth={4} />
        {[220, 260, 300, 340, 380].map((x) => (
          <circle key={x} cx={x} cy={560} r={6} fill={RED} />
        ))}
        <Necklace y={370} w={58} />
      </g>

      {/* ---------- Vaijanti mala ---------- */}
      <path d={`M236 378 Q 300 ${378 + 720} 364 378`} stroke="#15803D" strokeWidth={6} fill="none" />
      {mala.map((m, i) => (
        <circle key={i} cx={m.x} cy={m.y} r={9} fill={m.c} stroke={LINE} strokeWidth={2.5} />
      ))}

      {/* ---------- Bansuri pakde haath (neeche wala hissa) ---------- */}
      <Limb d="M224 392 Q 236 470 300 430 Q 350 398 378 336" w={42} color={SKIN} />
      <Band x={228} y={430} a={-80} />
      <Limb d="M376 392 Q 476 420 456 340" w={42} color={SKIN} />
      <Band x={444} y={398} a={60} />

      {/* ---------- Sir ---------- */}
      <g transform={`rotate(${headTilt} 300 345)`}>
        <rect x={272} y={322} width={56} height={38} fill={SKIN} stroke={LINE} strokeWidth={5} />
        {/* Ghungharale baal */}
        {[[214, 262], [206, 300], [222, 334], [386, 262], [394, 300], [378, 334]].map(([x, y]) => (
          <circle key={`${x}${y}`} cx={x} cy={y} r={24} fill={HAIR} stroke={LINE} strokeWidth={4} />
        ))}
        <circle cx={300} cy={254} r={84} fill={SKIN} stroke={LINE} strokeWidth={5} />
        <path d="M218 240 Q 226 182 300 176 Q 374 182 382 240 Q 352 206 300 206 Q 248 206 218 240Z" fill={HAIR} stroke={LINE} strokeWidth={4} />
        <circle cx={214} cy={296} r={11} fill={GOLD} stroke={LINE} strokeWidth={3} />
        <circle cx={386} cy={296} r={11} fill={GOLD} stroke={LINE} strokeWidth={3} />
        <Eyes y={258} dx={32} rx={18} ry={14} blink={blink} skin={SKIN} kajal />
        <path d="M248 234 Q 268 224 288 232 M312 232 Q 332 224 352 234" stroke={LINE} strokeWidth={5} fill="none" strokeLinecap="round" />
        <ellipse cx={256} cy={292} rx={14} ry={8} fill="#F472B6" opacity={0.35} />
        <ellipse cx={344} cy={292} rx={14} ry={8} fill="#F472B6" opacity={0.35} />
        {/* Tilak (gopi chandan) */}
        <path d="M288 196 L 292 226 L 308 226 L 312 196" stroke="#FDE68A" strokeWidth={5} fill="none" strokeLinecap="round" />
        <line x1={300} y1={200} x2={300} y2={224} stroke={RED} strokeWidth={4} strokeLinecap="round" />
        <Crown y={194} w={150} h={96} />
        {/* Mor-pankh */}
        <g transform={`rotate(${feather + 18} 318 120)`}>
          <path d="M318 120 Q 322 60 330 6" stroke="#166534" strokeWidth={4} fill="none" />
          {[-14, -8, -2, 4, 10].map((dx, i) => (
            <path key={i} d={`M326 ${96 - i * 16} q ${dx} -16 ${dx * 2.2} -30`} stroke="#22C55E" strokeWidth={3} fill="none" opacity={0.8} />
          ))}
          <ellipse cx={330} cy={20} rx={28} ry={38} fill="#0F766E" stroke={LINE} strokeWidth={3} />
          <ellipse cx={330} cy={24} rx={19} ry={26} fill="#22D3EE" />
          <ellipse cx={330} cy={28} rx={12} ry={16} fill={GOLD} />
          <ellipse cx={330} cy={30} rx={7} ry={10} fill="#1E3A8A" />
        </g>
      </g>

      {/* ---------- Bansuri (honthon par) + haath upar ---------- */}
      <line x1={290} y1={306} x2={532} y2={340} stroke={LINE} strokeWidth={20} strokeLinecap="round" />
      <line x1={290} y1={306} x2={532} y2={340} stroke={FLUTE} strokeWidth={12} strokeLinecap="round" />
      {[320, 410, 500].map((x) => (
        <rect key={x} x={x - 5} y={306 + (x - 290) * 0.14 - 9} width={10} height={18} fill={GOLD} transform={`rotate(8 ${x} ${306 + (x - 290) * 0.14})`} />
      ))}
      {[350, 372, 394].map((x) => (
        <circle key={x} cx={x} cy={306 + (x - 290) * 0.14} r={3.5} fill={LINE} />
      ))}
      <path d="M512 346 Q 524 360 514 372" stroke={DUPATTA} strokeWidth={4} fill="none" />
      <circle cx={380} cy={326} r={22} fill={SKIN} stroke={LINE} strokeWidth={5} />
      <circle cx={456} cy={336} r={22} fill={SKIN} stroke={LINE} strokeWidth={5} />

      {/* ---------- Udte sur ---------- */}
      {[0, 1, 2].map((i) => {
        const t = ((f + i * 22) % 66) / 66;
        return <Note key={i} x={540 + t * 50 + Math.sin(t * 6 + i) * 10} y={330 - t * 170} o={interpolate(t, [0, 0.2, 0.8, 1], [0, 1, 1, 0])} s={0.9 + sway * 0.1} />;
      })}
    </svg>
  );
};
