// Free of React so they can be tested on their own.

/** A job is followed until it is done; the bar shows how far it got. */
export function progressOf(job) {
  if (!job || job.total === 0) {
    return 1;
  }

  return Math.min(1, job.done / job.total);
}

export const isFinished = (job) => job?.status === 'done';
