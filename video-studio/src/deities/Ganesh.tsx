import React from 'react';
import {BlessPalm, Band, Crown, Eyes, GOLD, GOLD_D, LINE, Limb, Necklace, RED, useIdle} from './parts';

const SKIN = '#F4A26B';
const SKIN_D = '#D97E45';
const EAR_IN = '#FAC9AA';
const DHOTI = '#FACC15';
const DHOTI_D = '#D9A50B';

/** 🐘 Ganesh ji — bade kaan (hilte), soond, ek daant, chaar haath (parashu · kamal · modak · ashirwad), chuha */
export const Ganesh: React.FC = () => {
  const {f, blink, breathe, headTilt, sway, glow} = useIdle(1);
  const ear = Math.sin(f / 9) * 6;
  const trunk = Math.sin(f / 23) * 4;
  const mouseTail = Math.sin(f / 6) * 12;

  return (
    <svg viewBox="0 0 600 900" width="100%" height="100%" style={{overflow: 'visible'}}>
      {/* ---------- Upar wale haath (peeche) ---------- */}
      <Limb d="M222 392 Q 130 380 96 292" w={40} color={SKIN} />
      <line x1={96} y1={390} x2={96} y2={160} stroke={LINE} strokeWidth={18} strokeLinecap="round" />
      <line x1={96} y1={390} x2={96} y2={160} stroke={GOLD_D} strokeWidth={10} strokeLinecap="round" />
      <path d="M96 170 Q 28 150 24 212 Q 60 200 96 212 Z" fill="#CBD5E1" stroke={LINE} strokeWidth={5} strokeLinejoin="round" />
      <circle cx={96} cy={292} r={24} fill={SKIN} stroke={LINE} strokeWidth={5} />

      <Limb d="M378 392 Q 470 380 504 292" w={40} color={SKIN} />
      <g transform={`translate(508 248) rotate(${sway * 4})`}>
        {[-60, -30, 0, 30, 60].map((a) => (
          <ellipse key={a} cx={0} cy={-24} rx={14} ry={30} fill="#F9A8D4" stroke={LINE} strokeWidth={3} transform={`rotate(${a})`} />
        ))}
        <circle r={12} fill={GOLD} stroke={LINE} strokeWidth={3} />
      </g>
      <circle cx={504} cy={292} r={24} fill={SKIN} stroke={LINE} strokeWidth={5} />

      {/* ---------- Pair ---------- */}
      <Limb d="M258 690 L 246 838" w={62} color={SKIN} />
      <Limb d="M342 690 L 354 838" w={62} color={SKIN} />
      <ellipse cx={232} cy={862} rx={52} ry={20} fill={SKIN} stroke={LINE} strokeWidth={5} />
      <ellipse cx={368} cy={862} rx={52} ry={20} fill={SKIN} stroke={LINE} strokeWidth={5} />
      <rect x={214} y={812} width={58} height={14} rx={6} fill={GOLD} stroke={LINE} strokeWidth={3} />
      <rect x={328} y={812} width={58} height={14} rx={6} fill={GOLD} stroke={LINE} strokeWidth={3} />

      {/* ---------- Dhoti ---------- */}
      <path d="M180 610 L420 610 L 440 760 Q 400 790 350 772 L 300 745 L 250 772 Q 200 790 160 760 Z" fill={DHOTI} stroke={LINE} strokeWidth={5} strokeLinejoin="round" />
      <path d="M168 760 Q 200 790 250 772 L 300 745 L 350 772 Q 400 790 432 760" stroke={RED} strokeWidth={9} fill="none" />
      <path d="M286 620 L314 620 L 322 790 L 300 808 L 278 790 Z" fill={DHOTI_D} stroke={LINE} strokeWidth={4} strokeLinejoin="round" />

      {/* ---------- Dhad + bada pet ---------- */}
      <g transform={`translate(300 620) scale(${breathe} ${breathe}) translate(-300 -620)`}>
        <path d="M212 372 Q300 340 388 372 L 405 470 L 195 470 Z" fill={SKIN} stroke={LINE} strokeWidth={5} strokeLinejoin="round" />
        <ellipse cx={300} cy={530} rx={128} ry={112} fill={SKIN} stroke={LINE} strokeWidth={5} />
        <ellipse cx={262} cy={500} rx={40} ry={55} fill="#FBBF8E" opacity={0.6} />
        <path d="M290 560 Q 300 572 310 560" stroke={SKIN_D} strokeWidth={5} fill="none" strokeLinecap="round" />
        {/* Janeu */}
        <path d="M232 380 Q 320 520 392 630" stroke="#FFF7D6" strokeWidth={5} fill="none" />
        <rect x={176} y={600} width={248} height={26} rx={9} fill={RED} stroke={LINE} strokeWidth={4} />
        {[200, 250, 300, 350, 400].map((x) => (
          <circle key={x} cx={x} cy={613} r={6} fill={GOLD} />
        ))}
        <Necklace y={372} w={64} />
      </g>

      {/* ---------- Neeche wale haath ---------- */}
      <Limb d="M220 425 Q 172 495 176 548" w={44} color={SKIN} />
      <Band x={190} y={470} a={-60} />
      <g>
        <path d="M128 560 Q 176 600 226 560 Z" fill={GOLD} stroke={LINE} strokeWidth={5} strokeLinejoin="round" />
        {[150, 176, 202].map((x, i) => (
          <path key={x} d={`M${x - 15} 560 Q ${x} ${528 - (i === 1 ? 8 : 0)} ${x + 15} 560 Z`} fill="#FDE68A" stroke={LINE} strokeWidth={3} />
        ))}
      </g>
      <circle cx={176} cy={570} r={22} fill={SKIN} stroke={LINE} strokeWidth={5} />

      <Limb d="M380 425 L 448 500" w={44} color={SKIN} />
      <g transform={`rotate(${sway * 3} 448 500)`}>
        <Limb d="M448 500 L 460 440" w={40} color={SKIN} />
        <Band x={455} y={470} a={-80} w={38} />
        <BlessPalm x={462} y={410} skin={SKIN} inner={EAR_IN} glow={glow} />
      </g>

      {/* ---------- Sir ---------- */}
      <g transform={`rotate(${headTilt} 300 360)`}>
        <g transform={`rotate(${-ear} 240 250)`}>
          <ellipse cx={188} cy={268} rx={70} ry={86} fill={SKIN} stroke={LINE} strokeWidth={5} />
          <ellipse cx={194} cy={270} rx={46} ry={60} fill={EAR_IN} />
        </g>
        <g transform={`rotate(${ear} 360 250)`}>
          <ellipse cx={412} cy={268} rx={70} ry={86} fill={SKIN} stroke={LINE} strokeWidth={5} />
          <ellipse cx={406} cy={270} rx={46} ry={60} fill={EAR_IN} />
        </g>
        <circle cx={300} cy={248} r={94} fill={SKIN} stroke={LINE} strokeWidth={5} />
        <ellipse cx={258} cy={296} rx={16} ry={10} fill="#F87171" opacity={0.4} />
        <ellipse cx={342} cy={296} rx={16} ry={10} fill="#F87171" opacity={0.4} />
        <Eyes y={252} dx={36} rx={12} ry={15} blink={blink} skin={SKIN} />
        <path d="M252 228 Q 266 220 280 226 M320 226 Q 334 220 348 228" stroke={LINE} strokeWidth={5} fill="none" strokeLinecap="round" />
        {/* Daant (ek poora, ek toota) */}
        <path d="M262 312 Q 240 336 250 350 Q 262 332 276 318 Z" fill="#FFFBEB" stroke={LINE} strokeWidth={4} strokeLinejoin="round" />
        <path d="M338 312 L 346 326 L 330 322 Z" fill="#FFFBEB" stroke={LINE} strokeWidth={4} strokeLinejoin="round" />
        {/* Soond */}
        <g transform={`rotate(${trunk} 300 290)`}>
          <path d="M300 282 C 300 370, 336 410, 376 398 C 402 390, 398 360, 376 356" stroke={LINE} strokeWidth={52} fill="none" strokeLinecap="round" />
          <path d="M300 282 C 300 370, 336 410, 376 398 C 402 390, 398 360, 376 356" stroke={SKIN} strokeWidth={43} fill="none" strokeLinecap="round" />
          {[318, 340, 362].map((y) => (
            <path key={y} d={`M${288 + (y - 318) * 0.4} ${y} Q 300 ${y + 6} ${312 + (y - 318) * 0.9} ${y - 2}`} stroke={SKIN_D} strokeWidth={4} fill="none" />
          ))}
        </g>
        {/* Tilak */}
        <path d="M290 186 L 294 214 L 306 214 L 310 186" stroke="#fff" strokeWidth={4} fill="none" strokeLinecap="round" />
        <line x1={300} y1={190} x2={300} y2={212} stroke={RED} strokeWidth={6} strokeLinecap="round" />
        <Crown y={178} w={170} h={128} />
      </g>

      {/* ---------- Mooshak (chuha) ---------- */}
      <g transform="translate(470 832)">
        <path d={`M-40 6 Q -80 ${-10 + mouseTail} -96 ${-30 + mouseTail}`} stroke="#6B7280" strokeWidth={5} fill="none" strokeLinecap="round" />
        <ellipse cx={0} cy={0} rx={42} ry={28} fill="#9CA3AF" stroke={LINE} strokeWidth={4} />
        <circle cx={38} cy={-14} r={20} fill="#9CA3AF" stroke={LINE} strokeWidth={4} />
        <circle cx={30} cy={-34} r={10} fill="#F9A8D4" stroke={LINE} strokeWidth={3} />
        <circle cx={46} cy={-17} r={3.5} fill={LINE} />
        <circle cx={58} cy={-10} r={4} fill="#F472B6" />
        <path d="M44 10 Q 58 -6 70 10 Z" fill="#FDE68A" stroke={LINE} strokeWidth={3} />
      </g>
    </svg>
  );
};
