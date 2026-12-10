import React from 'react';
import {useCurrentFrame} from 'remotion';

/**
 * Flat-vector Hanuman ji (viewBox 600×900, pair y≈870 par).
 * Har hissa alag <g> me hai taaki alag animate ho:
 *   poonch (sway) · aankh (blink) · sir (halka jhukaav) · ashirwad haath (hilna) · saans (torso).
 */
const SKIN = '#E2572B';
const SKIN_D = '#B83E1A';
const MUZ = '#F8CB9C';
const GOLD = '#F6C443';
const GOLD_D = '#B8860B';
const RED = '#B91C1C';
const DHOTI = '#F59E0B';
const DHOTI_D = '#C2690A';
const LINE = '#4A1D0C';

/** Mota "stroke wala" ang: pehle outline, upar rang — cartoon look */
const Limb: React.FC<{d: string; w: number; color?: string}> = ({d, w, color = SKIN}) => (
  <>
    <path d={d} stroke={LINE} strokeWidth={w + 9} fill="none" strokeLinecap="round" strokeLinejoin="round" />
    <path d={d} stroke={color} strokeWidth={w} fill="none" strokeLinecap="round" strokeLinejoin="round" />
  </>
);

export const Hanuman: React.FC<{flying?: number}> = ({flying = 0}) => {
  const f = useCurrentFrame();

  const tail = Math.sin(f / 11) * 7 - flying * 25;
  const breathe = 1 + Math.sin(f / 18) * 0.012;
  const headTilt = Math.sin(f / 37) * 2.2;
  const bless = Math.sin(f / 19) * 3.5;
  // Har ~3.3 sec me 6 frame ki palak jhapak
  const b = f % 100;
  const blink = b > 93 ? Math.abs(b - 96.5) / 3.5 : 1;
  const glow = 0.45 + Math.sin(f / 8) * 0.25;

  return (
    <svg viewBox="0 0 600 900" width="100%" height="100%" style={{overflow: 'visible'}}>
      <defs>
        <radialGradient id="gadaHead" cx="38%" cy="35%" r="70%">
          <stop offset="0%" stopColor="#FFF4C2" />
          <stop offset="45%" stopColor={GOLD} />
          <stop offset="100%" stopColor={GOLD_D} />
        </radialGradient>
        <linearGradient id="skinShade" x1="0" y1="0" x2="1" y2="0">
          <stop offset="0%" stopColor={SKIN_D} />
          <stop offset="35%" stopColor={SKIN} />
          <stop offset="75%" stopColor={SKIN} />
          <stop offset="100%" stopColor={SKIN_D} />
        </linearGradient>
        <radialGradient id="palmGlow">
          <stop offset="0%" stopColor="#FFF7D6" stopOpacity="1" />
          <stop offset="100%" stopColor="#FFD54A" stopOpacity="0" />
        </radialGradient>
      </defs>

      {/* ---------- Poonch (sabse peeche) ---------- */}
      <g transform={`rotate(${tail} 330 610)`}>
        <Limb d="M330 610 C 480 640, 580 520, 525 375 C 495 290, 410 305, 440 372" w={26} />
        <circle cx={440} cy={372} r={17} fill={SKIN_D} stroke={LINE} strokeWidth={4} />
      </g>

      {/* ---------- Gada (peeche wala hissa) ---------- */}
      <g>
        <line x1={150} y1={312} x2={186} y2={650} stroke={LINE} strokeWidth={26} strokeLinecap="round" />
        <line x1={150} y1={312} x2={186} y2={650} stroke={GOLD_D} strokeWidth={17} strokeLinecap="round" />
        {[400, 440, 600].map((y) => {
          const x = 150 + (36 * (y - 312)) / 338;
          return <rect key={y} x={x - 14} y={y - 6} width={28} height={12} rx={4} fill={GOLD} stroke={LINE} strokeWidth={3} />;
        })}
        <circle cx={150} cy={250} r={66} fill="url(#gadaHead)" stroke={LINE} strokeWidth={5} />
        {[-36, -12, 12, 36].map((dx) => (
          <path key={dx} d={`M${150 + dx} 190 Q ${150 + dx * 1.5} 250 ${150 + dx} 310`} stroke={GOLD_D} strokeWidth={4} fill="none" opacity={0.75} />
        ))}
        <ellipse cx={128} cy={225} rx={16} ry={10} fill="#FFFBE6" opacity={0.8} />
        <rect x={124} y={306} width={52} height={18} rx={6} fill={GOLD} stroke={LINE} strokeWidth={4} />
        <circle cx={150} cy={178} r={14} fill={GOLD} stroke={LINE} strokeWidth={4} />
        <circle cx={150} cy={160} r={7} fill={RED} stroke={LINE} strokeWidth={3} />
      </g>

      {/* ---------- Pair ---------- */}
      <Limb d="M258 640 L 238 840" w={56} />
      <Limb d="M342 640 L 362 840" w={56} />
      <rect x={210} y={812} width={56} height={14} rx={6} fill={GOLD} stroke={LINE} strokeWidth={3} />
      <rect x={334} y={812} width={56} height={14} rx={6} fill={GOLD} stroke={LINE} strokeWidth={3} />
      <ellipse cx={226} cy={862} rx={50} ry={20} fill={SKIN} stroke={LINE} strokeWidth={5} />
      <ellipse cx={374} cy={862} rx={50} ry={20} fill={SKIN} stroke={LINE} strokeWidth={5} />

      {/* ---------- Dhoti ---------- */}
      <path
        d="M198 560 L402 560 L 430 705 Q 404 738 362 726 L 332 694 L 300 726 L 268 694 L 238 726 Q 196 738 170 705 Z"
        fill={DHOTI}
        stroke={LINE}
        strokeWidth={5}
        strokeLinejoin="round"
      />
      <path d="M240 590 L 228 700 M360 590 L 372 700" stroke={DHOTI_D} strokeWidth={5} fill="none" />
      <path d="M284 578 L316 578 L 328 770 L 300 792 L 272 770 Z" fill={DHOTI_D} stroke={LINE} strokeWidth={4} strokeLinejoin="round" />
      <path d="M180 705 Q 196 738 238 726 L 268 694 L 300 726 L 332 694 L 362 726 Q 404 738 420 705" stroke={RED} strokeWidth={9} fill="none" />

      {/* ---------- Dhad (saans) ---------- */}
      <g transform={`translate(300 560) scale(1 ${breathe}) translate(-300 -560)`}>
        <path
          d="M212 362 Q300 322 388 362 Q 414 462 398 562 L202 562 Q186 462 212 362Z"
          fill="url(#skinShade)"
          stroke={LINE}
          strokeWidth={5}
        />
        <path d="M248 425 Q300 452 352 425" stroke={SKIN_D} strokeWidth={5} fill="none" strokeLinecap="round" />
        <path d="M300 455 L300 535 M266 492 Q300 503 334 492 M272 525 Q300 533 328 525" stroke={SKIN_D} strokeWidth={4} fill="none" strokeLinecap="round" />
        {/* Dupatta */}
        <path d="M222 366 L 268 358 L 404 540 L 376 562 Z" fill={RED} stroke={LINE} strokeWidth={4} strokeLinejoin="round" />
        <path d="M268 358 L 404 540" stroke={GOLD} strokeWidth={5} />
        {/* Kamarband */}
        <rect x={194} y={545} width={212} height={30} rx={8} fill={RED} stroke={LINE} strokeWidth={4} />
        {[220, 260, 300, 340, 380].map((x) => (
          <circle key={x} cx={x} cy={560} r={6} fill={GOLD} />
        ))}
        {/* Haar */}
        <path d="M238 368 Q300 438 362 368" stroke={LINE} strokeWidth={14} fill="none" />
        <path d="M238 368 Q300 438 362 368" stroke={GOLD} strokeWidth={9} fill="none" />
        <circle cx={300} cy={414} r={16} fill={GOLD} stroke={LINE} strokeWidth={4} />
        <circle cx={300} cy={414} r={7} fill={RED} />
      </g>

      {/* ---------- Gada wala haath ---------- */}
      <Limb d="M228 386 Q 182 445 172 518" w={50} />
      <rect x={180} y={420} width={44} height={16} rx={6} fill={GOLD} stroke={LINE} strokeWidth={3} transform="rotate(-50 202 428)" />
      <circle cx={172} cy={520} r={28} fill={SKIN} stroke={LINE} strokeWidth={5} />
      <path d="M152 512 Q 172 504 192 512 M150 526 Q 172 518 194 526" stroke={SKIN_D} strokeWidth={4} fill="none" />

      {/* ---------- Ashirwad wala haath ---------- */}
      <Limb d="M372 388 L 446 468" w={48} />
      <rect x={392} y={412} width={44} height={16} rx={6} fill={GOLD} stroke={LINE} strokeWidth={3} transform="rotate(48 414 420)" />
      <g transform={`rotate(${bless} 446 468)`}>
        <circle cx={462} cy={350} r={70} fill="url(#palmGlow)" opacity={glow} />
        <Limb d="M446 468 L 460 392" w={44} />
        <rect x={438} y={430} width={40} height={12} rx={5} fill={GOLD} stroke={LINE} strokeWidth={3} transform="rotate(-80 458 436)" />
        {/* Hatheli + ungliyan */}
        {[-21, -7, 7, 21].map((dx, i) => (
          <rect key={dx} x={462 + dx - 8} y={i === 0 || i === 3 ? 304 : 292} width={16} height={50} rx={8} fill={SKIN} stroke={LINE} strokeWidth={4} />
        ))}
        <ellipse cx={462} cy={356} rx={33} ry={34} fill={SKIN} stroke={LINE} strokeWidth={5} />
        <ellipse cx={462} cy={358} rx={18} ry={19} fill={MUZ} />
        <path d="M430 362 Q 418 340 424 318" stroke={LINE} strokeWidth={14} strokeLinecap="round" fill="none" />
        <path d="M430 362 Q 418 340 424 318" stroke={SKIN} strokeWidth={8} strokeLinecap="round" fill="none" />
      </g>

      {/* ---------- Sir ---------- */}
      <g transform={`rotate(${headTilt} 300 345)`}>
        <rect x={270} y={322} width={60} height={40} fill={SKIN} stroke={LINE} strokeWidth={5} />
        {/* Kaan + kundal */}
        <circle cx={208} cy={258} r={27} fill={SKIN} stroke={LINE} strokeWidth={5} />
        <circle cx={208} cy={258} r={14} fill={MUZ} />
        <circle cx={392} cy={258} r={27} fill={SKIN} stroke={LINE} strokeWidth={5} />
        <circle cx={392} cy={258} r={14} fill={MUZ} />
        <circle cx={206} cy={296} r={13} fill="none" stroke={GOLD} strokeWidth={6} />
        <circle cx={394} cy={296} r={13} fill="none" stroke={GOLD} strokeWidth={6} />
        {/* Chehra */}
        <circle cx={300} cy={252} r={90} fill={SKIN} stroke={LINE} strokeWidth={5} />
        <ellipse cx={300} cy={294} rx={64} ry={50} fill={MUZ} />
        <ellipse cx={244} cy={290} rx={14} ry={9} fill="#F87171" opacity={0.45} />
        <ellipse cx={356} cy={290} rx={14} ry={9} fill="#F87171" opacity={0.45} />
        {/* Aankhen (blink) */}
        <g transform={`translate(0 246) scale(1 ${blink}) translate(0 -246)`}>
          <ellipse cx={268} cy={246} rx={17} ry={20} fill="#fff" stroke={LINE} strokeWidth={4} />
          <ellipse cx={332} cy={246} rx={17} ry={20} fill="#fff" stroke={LINE} strokeWidth={4} />
          <circle cx={271} cy={249} r={9} fill="#1F0A04" />
          <circle cx={335} cy={249} r={9} fill="#1F0A04" />
          <circle cx={274} cy={245} r={3} fill="#fff" />
          <circle cx={338} cy={245} r={3} fill="#fff" />
        </g>
        <path d="M248 222 Q 266 212 284 220 M316 220 Q 334 212 352 222" stroke={LINE} strokeWidth={6} fill="none" strokeLinecap="round" />
        {/* Naak + muskaan */}
        <ellipse cx={300} cy={276} rx={13} ry={8} fill={LINE} />
        <path d="M270 304 Q300 328 330 304" stroke={LINE} strokeWidth={5} fill="none" strokeLinecap="round" />
        {/* Tilak */}
        <path d="M290 194 L 294 216 L 306 216 L 310 194" stroke="#fff" strokeWidth={4} fill="none" strokeLinecap="round" />
        <line x1={300} y1={196} x2={300} y2={216} stroke={RED} strokeWidth={5} strokeLinecap="round" />
        {/* Mukut */}
        <path
          d="M222 186 L 236 122 L 268 144 L 300 70 L 332 144 L 364 122 L 378 186 Z"
          fill={GOLD}
          stroke={LINE}
          strokeWidth={5}
          strokeLinejoin="round"
        />
        <path d="M236 122 L 248 180 M364 122 L 352 180 M300 70 L 300 120" stroke={GOLD_D} strokeWidth={4} />
        <rect x={218} y={172} width={164} height={22} rx={6} fill={GOLD_D} stroke={LINE} strokeWidth={4} />
        {[240, 270, 330, 360].map((x) => (
          <circle key={x} cx={x} cy={183} r={4} fill="#FFF4C2" />
        ))}
        <circle cx={300} cy={152} r={14} fill={RED} stroke={LINE} strokeWidth={4} />
        <circle cx={296} cy={148} r={4} fill="#FCA5A5" />
        <circle cx={255} cy={163} r={8} fill="#16A34A" stroke={LINE} strokeWidth={3} />
        <circle cx={345} cy={163} r={8} fill="#16A34A" stroke={LINE} strokeWidth={3} />
        <circle cx={300} cy={66} r={11} fill={RED} stroke={LINE} strokeWidth={4} />
      </g>
    </svg>
  );
};
