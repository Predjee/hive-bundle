const COLORS = ['primary', 'onPrimary', 'primaryText', 'text', 'muted', 'border', 'surface', 'background', 'danger'];
const RADII = ['small', 'medium', 'large'];

// An empty field shows the value beneath the house style: the configuration and the host's providers.
export function previewValues(data) {
  const beneath = data?._preview?.beneath ?? {};
  const fonts = data?._preview?.fonts ?? {};
  const value = (field) => {
    const own = data?.[field];

    return own === null || own === undefined || own === '' ? beneath[field] : own;
  };

  return {
    colors: Object.fromEntries(COLORS.map((role) => [role, value(`${role}Color`)])),
    radii: Object.fromEntries(RADII.map((radius) => [radius, `${Number(value(`${radius}Radius`)) || 0}px`])),
    bodyFont: fonts[value('bodyFont')] ?? 'inherit',
    headingFont: fonts[value('headingFont')] ?? 'inherit',
  };
}
