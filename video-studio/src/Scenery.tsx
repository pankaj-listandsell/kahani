import React from 'react';
import {AbsoluteFill, Easing, interpolate, interpolateColors, random, useCurrentFrame} from 'remotion';

const clamp = {extrapolateLeft: 'clamp', extrapolateRight: 'clamp'} as const;

/** Aasmaan ke rang: [shuru (raat), baad me] — upar / beech / neeche. stars = baad me taare kitne dikhen (0-1) */
export type SkyPalette = {top: [string, string]; mid: [string, string]; bot: [string, string]; stars?: number};

export const DAWN: SkyPalette = {top: ['#120830', '#5B1A6B'], mid: ['#3B1257', '#E0561F'], bot: ['#5C1E3A', '#FFC24A']};

/** Raat → bhor → kesariya subah (ya kirdaar ki apni theme) */
export const Sky: React.FC<{p?: SkyPalette}> = ({p = DAWN}) => {
  const f = useCurrentFrame();
  const top = interpolateColors(f, [0, 160], p.top);
  const mid = interpolateColors(f, [0, 160], p.mid);
  const bot = interpolateColors(f, [0, 160], p.bot);
  const starOp = interpolate(f, [0, 110], [1, p.stars ?? 0], clamp);

  return (
    <AbsoluteFill style={{background: `linear-gradient(180deg, ${top} 0%, ${mid} 48%, ${bot} 78%)`}}>
      <svg width="1080" height="1920" style={{position: 'absolute', opacity: starOp}}>
        {new Array(60).fill(0).map((_, i) => {
          const x = random(`sx${i}`) * 1080;
          const y = random(`sy${i}`) * 1100;
          const tw = 0.5 + 0.5 * Math.sin(f / 6 + i);
          return <circle key={i} cx={x} cy={y} r={1.5 + random(`sr${i}`) * 2.5} fill="#FFF7D6" opacity={tw} />;
        })}
      </svg>
    </AbsoluteFill>
  );
};

/** Ugta suraj + ghoomti kirne (Hanuman ji ke peeche prabha-mandal ka kaam bhi karta hai) */
export const Sun: React.FC<{y: number; moon?: boolean}> = ({y, moon = false}) => {
  const f = useCurrentFrame();
  const sunY = interpolate(f, [0, 150], [1500, y], {...clamp, easing: Easing.out(Easing.cubic)});
  const rayOp = interpolate(f, [60, 170], [0, moon ? 0.22 : 0.55], clamp);
  const c = moon
    ? {core: ['#FFFFFF', '#E2E8F0', '#A5B4FC'], glow: ['#E0E7FF', '#6366F1'], ray: '#E0E7FF'}
    : {core: ['#FFFDF0', '#FFE58A', '#FFB020'], glow: ['#FFE9A8', '#FF9A1F'], ray: '#FFF1B8'};

  return (
    <AbsoluteFill>
      <svg width="1080" height="1920" style={{position: 'absolute'}}>
        <defs>
          <radialGradient id="sunCore">
            <stop offset="0%" stopColor={c.core[0]} />
            <stop offset="55%" stopColor={c.core[1]} />
            <stop offset="100%" stopColor={c.core[2]} />
          </radialGradient>
          <radialGradient id="sunGlow">
            <stop offset="0%" stopColor={c.glow[0]} stopOpacity="0.9" />
            <stop offset="100%" stopColor={c.glow[1]} stopOpacity="0" />
          </radialGradient>
        </defs>
        <g transform={`translate(540 ${sunY})`}>
          <g transform={`rotate(${f * 0.35})`} opacity={rayOp}>
            {new Array(24).fill(0).map((_, i) => (
              <polygon key={i} points="-26,0 26,0 0,-760" fill={c.ray} transform={`rotate(${i * 15})`} opacity={i % 2 ? 0.35 : 0.7} />
            ))}
          </g>
          <circle r={520} fill="url(#sunGlow)" />
          <circle r={250} fill="url(#sunCore)" />
          {moon && (
            <g opacity={0.3}>
              <circle cx={-70} cy={-50} r={40} fill="#94A3B8" />
              <circle cx={80} cy={30} r={55} fill="#94A3B8" />
              <circle cx={-20} cy={110} r={28} fill="#94A3B8" />
            </g>
          )}
        </g>
      </svg>
    </AbsoluteFill>
  );
};

export const Clouds: React.FC = () => {
  const f = useCurrentFrame();
  const cloud = (x: number, y: number, s: number, speed: number, key: string) => {
    const cx = ((x + f * speed) % 1500) - 210;
    return (
      <g key={key} transform={`translate(${cx} ${y}) scale(${s})`} opacity={0.55}>
        <ellipse cx={0} cy={0} rx={110} ry={42} fill="#FFE3C2" />
        <ellipse cx={-70} cy={12} rx={70} ry={32} fill="#FFE3C2" />
        <ellipse cx={75} cy={10} rx={80} ry={34} fill="#FFE3C2" />
        <ellipse cx={10} cy={-28} rx={65} ry={38} fill="#FFF1DE" />
      </g>
    );
  };
  return (
    <AbsoluteFill>
      <svg width="1080" height="1920" style={{position: 'absolute'}}>
        {cloud(100, 520, 1.1, 0.8, 'a')}
        {cloud(800, 380, 0.8, 0.5, 'b')}
        {cloud(450, 1040, 1.3, 1.1, 'c')}
        {cloud(1250, 860, 0.9, 0.7, 'd')}
      </svg>
    </AbsoluteFill>
  );
};

/** 3 parat pahaad — aage wali parat dheere upar (parallax) */
export const Mountains: React.FC = () => {
  const f = useCurrentFrame();
  const p = interpolate(f, [0, 200], [60, 0], {...clamp, easing: Easing.out(Easing.cubic)});
  return (
    <AbsoluteFill>
      <svg width="1080" height="1920" style={{position: 'absolute'}}>
        <path
          transform={`translate(0 ${p * 0.4})`}
          d="M0 1400 L 120 1220 L 230 1300 L 380 1120 L 520 1260 L 690 1100 L 840 1250 L 960 1160 L1080 1240 L1080 1920 L0 1920Z"
          fill="#8E3B5E"
          opacity={0.55}
        />
        <path
          transform={`translate(0 ${p * 0.7})`}
          d="M0 1520 L 150 1350 L 270 1430 L 410 1290 L 545 1410 L 700 1270 L 860 1410 L 985 1330 L1080 1390 L1080 1920 L0 1920Z"
          fill="#5E1F45"
        />
        <path d="M380 1120 L 350 1156 L 372 1150 L 392 1165 L 410 1150 Z M690 1100 L 662 1135 L 685 1128 L 705 1142 L 722 1130 Z" fill="#F8D5C2" opacity={0.6} transform={`translate(0 ${p * 0.4})`} />
        <path
          transform={`translate(0 ${p})`}
          d="M0 1920 L0 1600 Q 200 1520 370 1478 L 455 1446 L 625 1446 L 710 1478 Q 880 1520 1080 1570 L1080 1920 Z"
          fill="#2E0B24"
        />
        <path transform={`translate(0 ${p})`} d="M455 1446 L 625 1446 L 600 1462 L 480 1462 Z" fill="#4A1638" />
      </svg>
    </AbsoluteFill>
  );
};

/** Genda phool ki pankhudiyan (deterministic random — har render me same) */
export const Petals: React.FC<{start: number}> = ({start}) => {
  const f = useCurrentFrame() - start;
  if (f < 0) return null;
  return (
    <AbsoluteFill>
      <svg width="1080" height="1920" style={{position: 'absolute'}}>
        {new Array(46).fill(0).map((_, i) => {
          const delay = random(`pd${i}`) * 120;
          const t = f - delay;
          if (t < 0) return null;
          const speed = 4 + random(`ps${i}`) * 5;
          const x = random(`px${i}`) * 1080 + Math.sin(t / 14 + i) * 40;
          const y = -40 + t * speed;
          if (y > 1960) return null;
          const color = ['#F59E0B', '#FBBF24', '#EA580C', '#DC2626'][i % 4];
          return (
            <ellipse key={i} cx={x} cy={y} rx={13} ry={7} fill={color} transform={`rotate(${t * 6 + i * 30} ${x} ${y})`} opacity={0.95} />
          );
        })}
      </svg>
    </AbsoluteFill>
  );
};

/** Jalta diya — lau timtimaati hai */
export const Diya: React.FC<{x: number; y: number; appear: number}> = ({x, y, appear}) => {
  const f = useCurrentFrame();
  const s = interpolate(f, [appear, appear + 20], [0, 1], {...clamp, easing: Easing.out(Easing.back(2))});
  const flick = 1 + Math.sin(f / 2.3) * 0.08 + Math.sin(f / 5.1) * 0.06;
  return (
    <svg width="220" height="220" viewBox="-110 -150 220 220" style={{position: 'absolute', left: x - 110, top: y - 150, transform: `scale(${s})`}}>
      <defs>
        <radialGradient id={`dg${x}`}>
          <stop offset="0%" stopColor="#FFE9A8" stopOpacity="0.9" />
          <stop offset="100%" stopColor="#FF9A1F" stopOpacity="0" />
        </radialGradient>
      </defs>
      <circle cx={0} cy={-60} r={95 * flick} fill={`url(#dg${x})`} />
      <g transform={`translate(0 -22) scale(${1 / flick} ${flick}) translate(0 22)`}>
        <path d="M0 -110 C 26 -70, 22 -38, 0 -22 C -22 -38, -26 -70, 0 -110Z" fill="#FFB020" />
        <path d="M0 -84 C 12 -62, 10 -44, 0 -34 C -10 -44, -12 -62, 0 -84Z" fill="#FFF7D6" />
      </g>
      <path d="M-80 -20 Q 0 -4 80 -20 Q 70 40 0 46 Q -70 40 -80 -20Z" fill="#B45309" stroke="#4A1D0C" strokeWidth={5} />
      <path d="M-62 4 Q 0 18 62 4" stroke="#F6C443" strokeWidth={5} fill="none" />
      <circle cx={-30} cy={22} r={5} fill="#F6C443" />
      <circle cx={0} cy={27} r={5} fill="#F6C443" />
      <circle cx={30} cy={22} r={5} fill="#F6C443" />
    </svg>
  );
};

/** Ghoomta sunehra prabha-mandal + chamakte taare */
export const Halo: React.FC<{cx: number; cy: number; opacity: number}> = ({cx, cy, opacity}) => {
  const f = useCurrentFrame();
  return (
    <svg width="1080" height="1920" style={{position: 'absolute', left: 0, top: 0, opacity}}>
      <g transform={`translate(${cx} ${cy})`}>
        <g transform={`rotate(${-f * 0.6})`}>
          <circle r={190} fill="none" stroke="#FFE58A" strokeWidth={6} strokeDasharray="4 18" strokeLinecap="round" />
          {new Array(16).fill(0).map((_, i) => (
            <path key={i} d="M0 -205 L 10 -228 L 0 -252 L -10 -228 Z" fill="#FFF1B8" transform={`rotate(${i * 22.5})`} />
          ))}
        </g>
        <circle r={160} fill="none" stroke="#FFF7D6" strokeWidth={3} opacity={0.8} />
      </g>
      {new Array(14).fill(0).map((_, i) => {
        const a = random(`ha${i}`) * Math.PI * 2;
        const r = 260 + random(`hr${i}`) * 260;
        const tw = Math.max(0, Math.sin(f / 7 + i * 1.7));
        const x = cx + Math.cos(a) * r;
        const y = cy + 260 + Math.sin(a) * r * 1.3;
        return (
          <path key={i} d={`M${x} ${y - 16} L ${x + 4} ${y - 4} L ${x + 16} ${y} L ${x + 4} ${y + 4} L ${x} ${y + 16} L ${x - 4} ${y + 4} L ${x - 16} ${y} L ${x - 4} ${y - 4} Z`} fill="#FFF7D6" opacity={tw} />
        );
      })}
    </svg>
  );
};
