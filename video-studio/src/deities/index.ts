import React from 'react';
import {Hanuman} from '../Hanuman';
import {DAWN, SkyPalette} from '../Scenery';
import {Durga} from './Durga';
import {Ganesh} from './Ganesh';
import {Krishna} from './Krishna';
import {Sai} from './Sai';
import {Shiv} from './Shiv';

/**
 * Kirdaar → chitra + theme. Naya kirdaar = nayi file (viewBox 600×900, sir ≈ (300,252)) + yahan ek entry
 * + Laravel me {@see app/Support/VectorVideo.php} DEITIES.
 *   entry: 'fly' = upar-daayein se udte hue (Hanuman ji), 'appear' = roshni me prakat
 */
export type DeityKey = 'hanuman' | 'ganesh' | 'shiv' | 'krishna' | 'durga' | 'sai';

export type DeityLook = {
  Component: React.FC<{flying?: number}>;
  entry: 'fly' | 'appear';
  sky: SkyPalette;
  moon?: boolean;
  card: [string, string];
  accent: string;
};

export const DEITY_LOOK: Record<DeityKey, DeityLook> = {
  hanuman: {Component: Hanuman, entry: 'fly', sky: DAWN, card: ['rgba(92,14,30,0.92)', 'rgba(60,8,20,0.92)'], accent: '#F6C443'},
  ganesh: {
    Component: Ganesh,
    entry: 'appear',
    sky: {top: ['#120830', '#6B2A7A'], mid: ['#3B1257', '#F07A1F'], bot: ['#5C1E3A', '#FFD24A']},
    card: ['rgba(120,30,10,0.92)', 'rgba(80,16,6,0.92)'],
    accent: '#FCD34D',
  },
  shiv: {
    Component: Shiv,
    entry: 'appear',
    sky: {top: ['#05081F', '#141B46'], mid: ['#0E1438', '#2E3F86'], bot: ['#1A1F4A', '#7C93D4'], stars: 0.7},
    moon: true,
    card: ['rgba(15,23,62,0.92)', 'rgba(8,12,40,0.92)'],
    accent: '#C7D2FE',
  },
  krishna: {
    Component: Krishna,
    entry: 'appear',
    sky: {top: ['#160A35', '#3B1F6B'], mid: ['#3B1257', '#C2417A'], bot: ['#5C1E3A', '#FFB36B']},
    card: ['rgba(30,27,90,0.92)', 'rgba(18,14,60,0.92)'],
    accent: '#FDE68A',
  },
  durga: {
    Component: Durga,
    entry: 'appear',
    sky: {top: ['#1A0610', '#7A1030'], mid: ['#3B0A20', '#E0461F'], bot: ['#5C1E2A', '#FFC24A']},
    card: ['rgba(110,8,24,0.94)', 'rgba(70,4,14,0.94)'],
    accent: '#FCD34D',
  },
  sai: {
    Component: Sai,
    entry: 'appear',
    sky: {top: ['#0F1A3A', '#3D5A9A'], mid: ['#2A2F5A', '#F0A868'], bot: ['#3A2A4A', '#FFE0A8']},
    card: ['rgba(60,40,20,0.92)', 'rgba(40,24,10,0.92)'],
    accent: '#FDE68A',
  },
};
