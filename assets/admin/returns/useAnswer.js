import { useEffect, useState } from 'react';
import { getJson } from '../shared/request';

/** What the server says at this address, the last answer until there is a new one; `failed` holds its message. */
export default function useAnswer(url, start) {
  const [state, setState] = useState({ answer: start, failed: null });
  useEffect(() => {
    let current = true;
    getJson(url).then(
      (answer) => current && setState({ answer, failed: null }),
      (error) => current && setState((last) => ({ ...last, failed: error.message || true })),
    );

    return () => {
      current = false;
    };
  }, [url]);

  return state;
}
