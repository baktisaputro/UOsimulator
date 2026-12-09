/**
 * uo-core: logika simulator UO tanpa DOM dan tanpa kerangka UI.
 * Dipakai simulator web (bundel IIFE global `UOCore`) dan nanti aplikasi NSH (impor TS langsung). Lihat docs/migrasi-nsh.md.
 */
export * from './types.ts';
export { isAnswered, isCorrect, grade } from './scoring.ts';
export { shuffle, qStats, poolFor, buildPack } from './pack.ts';
export type { QuestionStats } from './pack.ts';
export { MIN_UAS, examFormat, minScore, mergeHistory } from './exam.ts';
export { LETTERS, CAUSE, formatDuration, answerText, keyText } from './format.ts';
export { normalize, near, courseRow, scoreRow, findCourses } from './search.ts';
export type { CourseRow } from './search.ts';
