<?php

/*
 * The bad word filter (VanDmade\Cuztomisable\Support\ProfanityFilter). Request classes use it two ways: list fields in
 * $censor to have them starred out once they pass (CuztomisableRequest), or add the NoProfanity rule to turn them away.
 * A listed word is caught wherever it's a whole word, with common endings (s, es, ed, er, ing...) and the usual
 * disguises: 4 for a, 3 for e, 1 or ! for i, 0 for o, 5 or $ for s, @ for a, letters doubled up ("shiiit"), and dots or
 * dashes between letters ("s.h.i.t"). Only whole words, so "class" or "Scunthorpe" are left alone.
 *
 * A host app replaces the list in config/cuztomisable/profanity.php, or adds to it with 'extra' - lower case, letters only.
 */
return [
    // Words added on top of the list below (a host app's own)
    'extra' => [],
    'words' => [
        // Swearing
        'fuck', 'fucker', 'fuckin', 'motherfucker', 'motherfuckin', 'fck', 'fuk', 'fuq', 'phuck', 'wtf', 'stfu', 'gtfo',
        'shit', 'shitty', 'bullshit', 'horseshit', 'shithead', 'shithole', 'sht',
        'bitch', 'bitchy', 'biatch', 'btch',
        'ass', 'asshole', 'arse', 'arsehole', 'jackass', 'dumbass', 'fatass', 'badass', 'smartass', 'asshat',
        'bastard', 'damn', 'goddamn', 'dammit', 'crap', 'piss', 'pissed', 'bollocks', 'bugger', 'wanker', 'tosser',
        'dick', 'dickhead', 'cock', 'cocksucker', 'prick', 'pussy', 'cunt', 'twat', 'douche', 'douchebag',
        'slut', 'whore', 'skank', 'hoe', 'tits', 'titties', 'boobs', 'jizz', 'cum', 'dildo', 'porn', 'porno',
        'blowjob', 'handjob', 'rimjob', 'jerkoff', 'wank', 'horny', 'milf',
        // Slurs and hate
        'nigger', 'nigga', 'nigg', 'negro', 'chink', 'gook', 'spic', 'spick', 'wetback', 'beaner', 'kike', 'kyke',
        'raghead', 'towelhead', 'sandnigger', 'coon', 'jigaboo', 'porchmonkey', 'gyp', 'gypsy', 'cracker',
        'fag', 'faggot', 'fagot', 'dyke', 'tranny', 'shemale', 'homo',
        'retard', 'retarded', 'tard', 'spaz', 'mong',
        'nazi', 'hitler', 'kys',
    ],
];
