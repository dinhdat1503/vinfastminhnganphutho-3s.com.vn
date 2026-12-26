'use strict';

const VFCostEstimate = {
  calculateLoan(carPrice, downPercent, months, annualRate) {
    const downPayment = Math.round(carPrice * downPercent / 100);
    const loanAmount = carPrice - downPayment;
    const regularPrincipal = Math.floor(loanAmount / months);
    const rateTenths = Math.round(annualRate * 10);
    let balance = loanAmount;
    const schedule = [];

    for (let month = 1; month <= months; month++) {
      const principal = month === months ? balance : regularPrincipal;
      const interest = Math.round(balance * rateTenths / 12000);
      balance -= principal;
      schedule.push({ month, principal, interest, total: principal + interest, balance });
    }

    return { downPayment, loanAmount, schedule };
  },

  registrationFees(policy, feeGroup, metro, organization) {
    if (policy.registrationTax === null) return null;

    const underSix = feeGroup === 'under_six';
    if (underSix || feeGroup === 'six_to_nine') {
      const rate = policy.passenger;
      return {
        truocba: policy.registrationTax,
        bienso: metro ? rate.plateMetro : rate.plateOther,
        dangkiem: rate.inspection,
        duongbo: organization ? rate.roadOrganization : rate.roadIndividual,
        tnds: underSix ? rate.insuranceUnderSix : rate.insuranceSixToNine,
      };
    }

    if (feeGroup === 'light_van') {
      const rate = policy.lightVan;
      return {
        truocba: policy.registrationTax,
        bienso: metro ? rate.plateMetro : rate.plateOther,
        dangkiem: rate.inspection,
        duongbo: rate.road,
        tnds: rate.insurance,
      };
    }

    return null;
  },
};

if (typeof module === 'object' && module.exports) {
  module.exports = VFCostEstimate;
}
