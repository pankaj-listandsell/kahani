import React from 'react';
import {useCurrentFrame} from 'remotion';

/**
 * Saare kirdaaron ke saajhe hisse — ek jaisa cartoon style (mota outline, flat rang).
 * Har kirdaar viewBox 600×900 me: sir ka beech ≈ (300, 252), pair ≈ y 860 — taaki prabha-mandal,
 * suraj aur pahaad sab par same jagah baithe.
 */
export const LINE = '#3A1608';
export const GOLD = '#F6C443';
export const GOLD_D = '#B8860B';
export const RED = '#B91C1C';
export const WHITE = '#FFFDF7';

/** Mota "stroke wala" ang: pehle outline, upar rang */
export const Limb: React.FC<{d: string; w: number; color: string}> = ({d, w, color}) => (
  <>
    <path d={d} stroke={LINE} strokeWidth={w + 9} fill="none" strokeLinecap="round" strokeLinejoin="round" />
    <path d={d} stroke={color} strokeWidth={w} fill="none" strokeLinecap="round" strokeLinejoin="round" />
  </>
);

/** Saans, palak, halka jhukaav — har kirdaar me */
export const useIdle = (seed = 0) => {
  const f = useCurrentFrame();
  const b = (f + seed * 37) % 100;
  return {
    f,
    blink: b > 93 ? Math.abs(b - 96.5) / 3.5 : 1,
    breathe: 1 + Math.sin(f / 18) * 0.012,
    headTilt: Math.sin(f / 37) * 2,
    sway: Math.sin(f / 19),
    glow: 0.45 + Math.sin(f / 8) * 0.25,
  };
};

/** Do aankhen. calm = aadhi band palkein (dhyan wali mudra) */
export const Eyes: React.FC<{y: number; dx?: number; rx?: number; ry?: number; blink: number; skin: string; calm?: boolean; kajal?: boolean}> = ({
  y,
  dx = 32,
  rx = 16,
  ry = 19,
  blink,
  skin,
  calm = false,
  kajal = false,
}) => {
  const xs = [300 - dx, 300 + dx];
  return (
    <g transform={`translate(0 ${y}) scale(1 ${blink}) translate(0 ${-y})`}>
      {xs.map((x) => (
        <g key={x}>
          <ellipse cx={x} cy={y} rx={rx} ry={ry} fill="#fff" stroke={LINE} strokeWidth={kajal ? 6 : 4} />
          <circle cx={x + 2} cy={y + 3} r={rx * 0.55} fill="#1F0A04" />
          <circle cx={x + 5} cy={y - 1} r={rx * 0.18} fill="#fff" />
          {calm && <path d={`M${x - rx - 2} ${y + 1} Q ${x} ${y - ry * 1.4} ${x + rx + 2} ${y + 1} L ${x + rx + 2} ${y - ry - 4} L ${x - rx - 2} ${y - ry - 4} Z`} fill={skin} />}
          {calm && <path d={`M${x - rx} ${y + 1} Q ${x} ${y + 5} ${x + rx} ${y + 1}`} stroke={LINE} strokeWidth={4} fill="none" strokeLinecap="round" />}
          {kajal && <path d={`M${x + rx - 2} ${y - 4} L ${x + rx + 9} ${y - 9}`} stroke={LINE} strokeWidth={4} strokeLinecap="round" />}
        </g>
      ))}
    </g>
  );
};

export const Smile: React.FC<{y: number; w?: number; color?: string}> = ({y, w = 28, color = LINE}) => (
  <path d={`M${300 - w} ${y} Q 300 ${y + w * 0.8} ${300 + w} ${y}`} stroke={color} strokeWidth={5} fill="none" strokeLinecap="round" />
);

/** Ashirwad wali hatheli (abhay mudra) — (x, y) = hatheli ka beech */
export const BlessPalm: React.FC<{x: number; y: number; skin: string; inner: string; glow: number}> = ({x, y, skin, inner, glow}) => (
  <g>
    <defs>
      <radialGradient id={`pg${x}${y}`}>
        <stop offset="0%" stopColor="#FFF7D6" stopOpacity="1" />
        <stop offset="100%" stopColor="#FFD54A" stopOpacity="0" />
      </radialGradient>
    </defs>
    <circle cx={x} cy={y - 6} r={70} fill={`url(#pg${x}${y})`} opacity={glow} />
    {[-21, -7, 7, 21].map((dx, i) => (
      <rect key={dx} x={x + dx - 8} y={y - (i === 0 || i === 3 ? 52 : 64)} width={16} height={50} rx={8} fill={skin} stroke={LINE} strokeWidth={4} />
    ))}
    <ellipse cx={x} cy={y} rx={33} ry={34} fill={skin} stroke={LINE} strokeWidth={5} />
    <ellipse cx={x} cy={y + 2} rx={18} ry={19} fill={inner} />
    <path d={`M${x - 32} ${y + 6} Q ${x - 44} ${y - 16} ${x - 38} ${y - 38}`} stroke={LINE} strokeWidth={14} strokeLinecap="round" fill="none" />
    <path d={`M${x - 32} ${y + 6} Q ${x - 44} ${y - 16} ${x - 38} ${y - 38}`} stroke={skin} strokeWidth={8} strokeLinecap="round" fill="none" />
  </g>
);

/** Sunehra mukut — base y par, beech 300 */
export const Crown: React.FC<{y: number; w?: number; h?: number; gem?: string}> = ({y, w = 156, h = 110, gem = RED}) => {
  const l = 300 - w / 2;
  const r = 300 + w / 2;
  return (
    <g>
      <path
        d={`M${l} ${y} L ${l + 14} ${y - h * 0.58} L ${l + w * 0.29} ${y - h * 0.4} L 300 ${y - h} L ${r - w * 0.29} ${y - h * 0.4} L ${r - 14} ${y - h * 0.58} L ${r} ${y} Z`}
        fill={GOLD}
        stroke={LINE}
        strokeWidth={5}
        strokeLinejoin="round"
      />
      <path d={`M300 ${y - h} L 300 ${y - h * 0.45} M${l + 14} ${y - h * 0.58} L ${l + 26} ${y - 8} M${r - 14} ${y - h * 0.58} L ${r - 26} ${y - 8}`} stroke={GOLD_D} strokeWidth={4} />
      <rect x={l - 4} y={y - 12} width={w + 8} height={22} rx={6} fill={GOLD_D} stroke={LINE} strokeWidth={4} />
      {[0.15, 0.32, 0.68, 0.85].map((p) => (
        <circle key={p} cx={l + w * p} cy={y - 1} r={4} fill="#FFF4C2" />
      ))}
      <circle cx={300} cy={y - h * 0.38} r={13} fill={gem} stroke={LINE} strokeWidth={4} />
      <circle cx={296} cy={y - h * 0.38 - 4} r={4} fill="#fff" opacity={0.6} />
      <circle cx={l + w * 0.22} cy={y - 22} r={7} fill="#16A34A" stroke={LINE} strokeWidth={3} />
      <circle cx={r - w * 0.22} cy={y - 22} r={7} fill="#16A34A" stroke={LINE} strokeWidth={3} />
      <circle cx={300} cy={y - h - 4} r={10} fill={gem} stroke={LINE} strokeWidth={4} />
    </g>
  );
};

/** Haar — gale par sunehri mala + lolak */
export const Necklace: React.FC<{y?: number; w?: number}> = ({y = 368, w = 62}) => (
  <g>
    <path d={`M${300 - w} ${y} Q300 ${y + 70} ${300 + w} ${y}`} stroke={LINE} strokeWidth={14} fill="none" />
    <path d={`M${300 - w} ${y} Q300 ${y + 70} ${300 + w} ${y}`} stroke={GOLD} strokeWidth={9} fill="none" />
    <circle cx={300} cy={y + 46} r={15} fill={GOLD} stroke={LINE} strokeWidth={4} />
    <circle cx={300} cy={y + 46} r={6} fill={RED} />
  </g>
);

/** Kalai / baazu ka kangan — (x, y) par, angle deg */
export const Band: React.FC<{x: number; y: number; a: number; w?: number; color?: string}> = ({x, y, a, w = 42, color = GOLD}) => (
  <rect x={x - w / 2} y={y - 7} width={w} height={14} rx={6} fill={color} stroke={LINE} strokeWidth={3} transform={`rotate(${a} ${x} ${y})`} />
);
