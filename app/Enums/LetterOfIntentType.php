<?php

namespace App\Enums;

/**
 * Letters of Intent (TFOE(PE) Form 2) the District Governor sends the National President for each stage of the
 * applicants' (5) I's.
 */
enum LetterOfIntentType: string
{
    case IntroductionInterview = 'introduction_interview';
    case Initiation = 'initiation';
    case Orientation = 'orientation';
    case Induction = 'induction';
    case SpecialInduction = 'special_induction';

    public function label(): string
    {
        return match ($this) {
            self::IntroductionInterview => '1st & 2nd I – Introduction and Interview',
            self::Initiation => '3rd I – Inception/Initiation',
            self::Orientation => 'Orientation Seminar (Orients)',
            self::Induction => 'Induction',
            self::SpecialInduction => 'Special Induction',
        };
    }

    /**
     * The steps applicants complete at the activity this letter requests.
     *
     * @return list<InductionStep>
     */
    public function steps(): array
    {
        return match ($this) {
            self::IntroductionInterview => [InductionStep::Introduction, InductionStep::Interview],
            self::Initiation => [InductionStep::Initiation],
            self::Orientation => [InductionStep::Orientation],
            self::Induction, self::SpecialInduction => [InductionStep::Induction],
        };
    }

    /**
     * The step applicants must have completed before this activity, if any.
     */
    public function prerequisite(): ?InductionStep
    {
        return match ($this) {
            self::IntroductionInterview => null,
            self::Initiation => InductionStep::Interview,
            self::Orientation => InductionStep::Investigation,
            self::Induction, self::SpecialInduction => InductionStep::Orientation,
        };
    }

    /**
     * Default wording, with placeholders filled in when the letter is printed: {district}, {region}, {event_date},
     * {event_time}, {venue}, {applicant_count}, and {applicants} on a line of its own for the numbered list.
     */
    public function defaultBody(): string
    {
        $paragraphs = match ($this) {
            self::IntroductionInterview => [
                'This is to inform you that the {district} accepted additional applicants, majority of whom are residing in the {region}.',
                '{applicants}',
                "In this connection, we are respectfully requesting for your approval to prepare said applicants to undergo the (5) I's and comply with our rules and guidelines to become bona fide members of TFOE (PE).",
                'The proposed date of the Introduction and Interview (1st "I" and 2nd "I") will be on {event_date}, {event_time} at {venue}.',
                "The club committee concerned will also report the status, updates, and progress of the (5) I's to the National Officers prior to the conduct of the Mandatory Orientation Seminar and Induction. It is therefore our hope that the National President shall be kind enough to grant us this request.",
            ],
            self::Initiation => [
                'This is to inform you that the {district} accepted additional applicants, majority of whom are residing in the {region}.',
                '{applicants}',
                'In this connection, we would like to request the 3rd I Team of the Regional Executive Committee to conduct the "Inception/Initiation" activity.',
                "As part of the process, the applicants must undergo the steps called the (5) I's of becoming an Eagle, in compliance with the Policy Manual dated September 10, 2016, specifically on the membership procedures as stated in Section Two, and with Book Eight of the Eagles Magna Carta of 1989. The said applicants have already undergone the First and Second I's – Introduction and Interview, and all of them are ready for the next step in their journey in becoming an Eagle.",
                'The proposed date will be on {event_date}, {event_time}, at {venue}. It is therefore our hope that the National President shall be kind enough to grant us this request.',
            ],
            self::Orientation => [
                "This is to inform you that the {district} accepted additional applicants, majority of whom are residing in the {region}, who have completed the first four (4) I's and are now qualified for the ORIENTATION SEMINAR (ORIENTS) as the requirement prior to induction in becoming a member of TFOE (PE).",
                '{applicants}',
                'In connection with this, may we request our PEIL Executive Director or his representative to conduct the mandatory ORIENTATION Seminar at {event_time} on {event_date} at {venue}.',
                'It is therefore our hope that the National President shall be kind enough to grant us this request.',
            ],
            self::Induction => [
                'This is to inform you that the {district} accepted additional applicants, majority of whom are residing in the {region}, who were able to comply with all the requirements to become bona fide Eagles and are now ready for induction.',
                '{applicants}',
                'In this connection, we are respectfully requesting for your approval that the said applicants be inducted in a pinning ceremony, and we further request your presence as the Inducting Officer on {event_date}, {event_time} at {venue}.',
                'Attached herewith are the membership application forms and I.D. forms of the applicants.',
                'It is therefore our hope that the National President shall be kind enough to grant us this request to induct our additional applicants.',
            ],
            self::SpecialInduction => [
                'This is to inform you that the following applicant(s) from the {district} under the {region} were unable to attend the Induction Ceremony held on [date] at [place].',
                '{applicants}',
                '[State the reason the applicant(s) could not attend.] Nevertheless, the applicant(s) have fully complied with all the requirements to become bona fide Eagles and are now ready for induction.',
                'In this connection, we respectfully request your approval to allow the applicant(s) to be inducted through a Pinning Ceremony, and that the undersigned, in my capacity as District Governor, be authorized to serve as the Inducting Officer during the ceremony to be held on {event_date}, {event_time} at {venue}.',
                "Please be informed that the applicants' Membership Application Forms and I.D. Forms were already submitted.",
                'It is therefore our earnest hope that the National President will grant this request and approve the induction of our applicant(s).',
            ],
        };

        return implode("\n\n", [...$paragraphs, 'Thank you and more power.']);
    }

    /**
     * @return list<array{value: string, label: string, body: string}>
     */
    public static function options(): array
    {
        return array_map(
            fn (self $case): array => ['value' => $case->value, 'label' => $case->label(), 'body' => $case->defaultBody()],
            self::cases(),
        );
    }
}
